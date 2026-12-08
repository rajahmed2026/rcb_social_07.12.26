import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { Router, type NextFunction, type Request, type Response } from 'express';
import multer from 'multer';
import { normalizeBool, store } from '../store.js';
import { paginate } from '../services/cricket.js';
import { buildUpdatedSqlDump, writeUpdatedSqlFile } from '../sqlExport.js';
import { t } from '../i18n.js';
import type { TournamentRow } from '../types.js';

const settingsUploadDir = path.resolve(process.cwd(), 'public', 'images', 'settings');
const settingsUpload = multer({
  storage: multer.diskStorage({
    destination: (_req, _file, cb) => {
      try {
        fs.mkdirSync(settingsUploadDir, { recursive: true });
        cb(null, settingsUploadDir);
      } catch (err) {
        cb(err as Error, settingsUploadDir);
      }
    },
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname || '').toLowerCase() || '.png';
      const prefix = file.fieldname === 'favIcon' ? 'favicon' : 'logo';
      const rand = crypto.randomBytes(3).toString('hex');
      cb(null, `${prefix}-${Date.now()}-${rand}${ext}`);
    },
  }),
  limits: { fileSize: 4 * 1024 * 1024 },
  fileFilter: (_req, file, cb) => {
    if (/^image\//i.test(file.mimetype)) cb(null, true);
    else cb(new Error('Only image files are allowed for Logo and Fav Icon.'));
  },
});

const RESERVED_SITE_SETTING_KEYS = new Set([
  'site_name',
  'site_email',
  'site_logo',
  'site_favicon',
  'site_address',
  'site_address_bn',
  'site_phone',
  'social_facebook',
  'social_twitter',
  'social_youtube',
  'social_instagram',
  'social_linkedin',
  'contact_location',
  'contact_location_bn',
  'contact_phone',
  'contact_email',
  'contact_whatsapp',
  'about_who_text',
  'about_who_text_bn',
  'about_believe_text',
  'about_believe_text_bn',
  'about_mission_text',
  'about_mission_text_bn',
  'about_vision_text',
  'about_vision_text_bn',
  'about_home_text',
  'about_home_text_bn',
  'about_since',
  'about_image',
  'about_custom_sections',
]);

const router = Router();

interface AdminFlash {
  success?: string;
  error?: string;
}

function readAdminFlash(req: Request, res: Response): AdminFlash {
  const raw = req.cookies?.rcb_admin_flash;
  if (!raw) return {};
  res.clearCookie('rcb_admin_flash');
  try {
    return JSON.parse(String(raw)) as AdminFlash;
  } catch {
    return {};
  }
}

function setAdminFlash(res: Response, flash: AdminFlash): void {
  res.cookie('rcb_admin_flash', JSON.stringify(flash), {
    httpOnly: true,
    sameSite: 'lax',
    maxAge: 60_000,
  });
}

function parseIdArray(raw: unknown): number[] {
  if (!raw) return [];
  const arr = Array.isArray(raw) ? raw : [raw];
  return arr.map((v) => Number(v)).filter((n) => Number.isFinite(n) && n > 0);
}

function parseLimit(raw: unknown, fallback = 10): number {
  const n = Number(raw);
  return [10, 25, 50, 100].includes(n) ? n : fallback;
}

function sortTournamentsNewestFirst(a: TournamentRow, b: TournamentRow): number {
  const ca = String(a.created_at ?? '');
  const cb = String(b.created_at ?? '');
  if (ca !== cb) return cb.localeCompare(ca);
  return b.id - a.id;
}

function csvEscape(v: unknown): string {
  const s = String(v ?? '');
  if (/[",\n\r]/.test(s)) return `"${s.replace(/"/g, '""')}"`;
  return s;
}

// Shared admin template locals
router.use((req: Request, res: Response, next: NextFunction) => {
  const primaryUser = store.users.find((u) => u.id === 1) ?? store.users[0];
  const primaryRole = primaryUser ? store.getUserRole(primaryUser) : undefined;
  res.locals.adminUser = primaryUser
    ? {
        name: primaryUser.name,
        role: primaryRole?.name ?? 'Super Admin',
        avatar: store.getUserAvatarUrl(primaryUser),
        isSuperAdmin: primaryUser.role_id === 1 || (primaryRole?.name ?? '').toLowerCase() === 'super admin',
      }
    : {
        name: 'Super Admin',
        role: 'Super Admin',
        avatar: null,
        isSuperAdmin: true,
      };
  res.locals.visitorsToday = 1;
  res.locals.visitorsTotal = 142;
  res.locals.hasLiveMatch = store.matches.some((m) => m.status === 'live');
  res.locals.applicationsCount = store.playerApplications.length;
  res.locals.flash = req.method === 'GET' ? readAdminFlash(req, res) : {};
  next();
});

// ========================
// AUTH & DASHBOARD
// ========================
router.get('/login', (_req, res) => {
  res.render('backend/login', { error: null });
});

router.post('/login', (_req, res) => {
  res.redirect(303, '/admin');
});

router.post('/logout', (_req, res) => {
  res.redirect(303, '/admin/login');
});

router.get(['/', '/dashboard'], (_req, res) => {
  const stats = {
    completed: store.matches.filter((m) => m.status === 'completed').length,
    upcoming: store.matches.filter((m) => m.status === 'upcoming').length,
    live: store.matches.filter((m) => m.status === 'live').length,
    abandoned: store.matches.filter((m) => m.status === 'abandoned').length,
    total: store.matches.length,
  };

  const recentMatches = [...store.matches]
    .sort((a, b) => String(b.match_date ?? '').localeCompare(String(a.match_date ?? '')) || b.id - a.id)
    .slice(0, 6)
    .map((match) => {
      const oppTeam = store.getMatchOpponentTeam(match);
      return {
        match,
        oppName: store.getDisplayOpponentName(match, 'en'),
        oppLogo: store.getOpponentLogoUrl(match),
        oppSlug: oppTeam?.slug || null,
      };
    });

  const recentNews = [...store.newsPosts]
    .sort((a, b) => String(b.published_at ?? '').localeCompare(String(a.published_at ?? '')) || b.id - a.id)
    .slice(0, 4);

  const recentPlayers = [...store.players]
    .sort((a, b) => String(b.created_at ?? '').localeCompare(String(a.created_at ?? '')) || b.id - a.id)
    .slice(0, 4);

  res.render('backend/dashboard', {
    playersCount: store.players.length,
    teamsCount: store.teams.length,
    matchesCount: store.matches.length,
    newsCount: store.newsPosts.length,
    stats,
    recentMatches,
    recentNews,
    recentPlayers,
  });
});

// ========================
// STATUS TOGGLE (JSON AJAX)
// ========================
router.post('/status/:resource/:id', (req, res) => {
  const resource = String(req.params.resource || '');
  const id = Number(req.params.id);
  const result = store.toggleStatus(resource, id);
  if (!result.success) {
    res.status(404).json({ success: false, message: result.message });
    return;
  }
  res.json(result);
});

// ========================
// TOURNAMENTS (newest created first, 10 per page default)
// ========================
router.get('/tournaments', (req, res) => {
  const filterSearch = String(req.query.search ?? req.query.q ?? '').trim();
  const filterStatus = String(req.query.status ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const qLower = filterSearch.toLowerCase();

  const sorted = [...store.tournaments]
    .filter((tr) => {
      if (filterStatus === '1' && !normalizeBool(tr.is_active)) return false;
      if (filterStatus === '0' && normalizeBool(tr.is_active)) return false;
      if (!qLower) return true;
      return (
        tr.name.toLowerCase().includes(qLower) ||
        String(tr.name_bn ?? '').toLowerCase().includes(qLower) ||
        String(tr.season ?? '').toLowerCase().includes(qLower)
      );
    })
    .sort(sortTournamentsNewestFirst);

  const tournaments = paginate(sorted, req.query.page, filterLimit, '/admin/tournaments', req.query as Record<string, unknown>);
  res.render('backend/tournaments/index', {
    tournaments,
    filterLimit,
    filterStatus,
    filterSearch,
  });
});

router.get('/tournaments/create', (_req, res) => {
  const teams = [...store.teams].sort((a, b) => a.name.localeCompare(b.name));
  res.render('backend/tournaments/form', {
    tournament: null,
    teams,
    presetTeams: [],
  });
});

router.post('/tournaments', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (!name) {
    setAdminFlash(res, { error: 'Tournament name is required.' });
    res.redirect(303, '/admin/tournaments/create');
    return;
  }
  const created = store.createTournament({
    name,
    name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
    sort_order: Number(req.body?.sort_order ?? 0),
    is_active: req.body?.is_active === '1' || req.body?.is_active === 'on' || req.body?.is_active === true,
  });
  const teamIds = parseIdArray(req.body?.team_ids ?? req.body?.['team_ids[]']);
  store.syncTournamentTeams(created.id, teamIds);

  setAdminFlash(res, { success: `Tournament "${created.name}" created.` });
  res.redirect(303, '/admin/tournaments');
});

router.get('/tournaments/:id/edit', (req, res) => {
  const tournament = store.tournamentsById.get(Number(req.params.id));
  if (!tournament) {
    setAdminFlash(res, { error: 'Tournament not found.' });
    res.redirect('/admin/tournaments');
    return;
  }
  const teams = [...store.teams].sort((a, b) => a.name.localeCompare(b.name));
  const presetTeams = store.getTournamentTeams(tournament.id);
  res.render('backend/tournaments/form', {
    tournament,
    teams,
    presetTeams,
  });
});

router.post('/tournaments/:id', (req, res) => {
  const id = Number(req.params.id);
  const updated = store.updateTournament(id, {
    name: req.body?.name ? String(req.body.name) : undefined,
    name_bn: req.body?.name_bn !== undefined ? String(req.body.name_bn) : undefined,
    sort_order: req.body?.sort_order !== undefined ? Number(req.body.sort_order) : undefined,
    is_active: req.body?.is_active === '1' || req.body?.is_active === 'on',
  });
  if (!updated) {
    setAdminFlash(res, { error: 'Tournament not found.' });
    res.redirect(303, '/admin/tournaments');
    return;
  }
  const teamIds = parseIdArray(req.body?.team_ids ?? req.body?.['team_ids[]']);
  store.syncTournamentTeams(id, teamIds);

  setAdminFlash(res, { success: `Tournament "${updated.name}" updated.` });
  res.redirect(303, '/admin/tournaments');
});

router.post('/tournaments/:id/delete', (req, res) => {
  const ok = store.deleteTournament(Number(req.params.id));
  setAdminFlash(res, ok ? { success: 'Tournament deleted.' } : { error: 'Tournament not found.' });
  res.redirect(303, '/admin/tournaments');
});

// ========================
// MATCHES
// ========================
function filterMatchesList(query: Request['query']) {
  const filterSearch = String(query.search ?? query.q ?? '').trim();
  const filterStatus = String(query.status ?? '').trim();
  const filterTournament = String(query.tournament ?? '').trim();
  const qLower = filterSearch.toLowerCase();

  return [...store.matches]
    .sort((a, b) => (b.match_number ?? 0) - (a.match_number ?? 0) || b.id - a.id)
    .filter((m) => {
      if (filterStatus && m.status !== filterStatus) return false;
      if (filterTournament && String(m.tournament_id ?? '') !== filterTournament) return false;
      if (!qLower) return true;
      return (
        String(m.match_name ?? '').toLowerCase().includes(qLower) ||
        String(m.opponent_name ?? '').toLowerCase().includes(qLower) ||
        String(m.venue ?? '').toLowerCase().includes(qLower) ||
        String(m.match_number ?? '').includes(qLower)
      );
    });
}

router.get('/matches', (req, res) => {
  const filterSearch = String(req.query.search ?? req.query.q ?? '').trim();
  const filterStatus = String(req.query.status ?? '').trim();
  const filterTournament = String(req.query.tournament ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);

  const list = filterMatchesList(req.query).map((match) => {
    const oppTeam = store.getMatchOpponentTeam(match);
    return {
      match,
      oppName: store.getDisplayOpponentName(match, 'en'),
      oppSlug: oppTeam?.slug || null,
      firstSide: store.getFirstBattingSide(match),
    };
  });

  const matches = paginate(list, req.query.page, filterLimit, '/admin/matches', req.query as Record<string, unknown>);
  const tournaments = [...store.tournaments].sort(sortTournamentsNewestFirst);
  const exp = new URLSearchParams();
  if (filterSearch) exp.set('search', filterSearch);
  if (filterStatus) exp.set('status', filterStatus);
  if (filterTournament) exp.set('tournament', filterTournament);

  res.render('backend/matches/index', {
    matches,
    tournaments,
    filterLimit,
    filterStatus,
    filterTournament,
    filterSearch,
    exportQuery: exp.toString(),
  });
});

router.get('/matches/export', (req, res) => {
  const rows = filterMatchesList(req.query);
  const lines = [
    ['Match No', 'Match Name', 'Opponent', 'Venue', 'Date', 'Status', 'Result'].join(','),
    ...rows.map((m) =>
      [m.match_number ?? '', m.match_name ?? '', m.opponent_name, m.venue ?? '', m.match_date ?? '', m.status, m.result_text ?? '']
        .map(csvEscape)
        .join(','),
    ),
  ];
  res.setHeader('Content-Type', 'text/csv; charset=UTF-8');
  res.setHeader('Content-Disposition', 'attachment; filename="matches.csv"');
  res.send(lines.join('\n'));
});

function buildMatchFormLocals(match: (typeof store.matches)[number] | null) {
  const rcbTeam = store.rcbTeam ?? store.teams[0] ?? null;
  const allTeams = [...store.teams]
    .sort((a, b) => a.name.localeCompare(b.name))
    .map((tm) => ({ id: tm.id, name: tm.name }));
  const tournaments = [...store.tournaments].sort(sortTournamentsNewestFirst);
  const tournamentTeams: Record<string, Array<{ id: number; name: string }>> = {};
  for (const tr of tournaments) {
    tournamentTeams[String(tr.id)] = store.getTournamentTeams(tr.id).map((tm) => ({ id: tm.id, name: tm.name }));
  }

  let matchDateInput = new Date().toISOString().slice(0, 10);
  let matchTimeInput = '07:00';
  if (match?.match_date) {
    const mDate = String(match.match_date);
    matchDateInput = mDate.slice(0, 10);
    if (match.match_time) {
      matchTimeInput = String(match.match_time).slice(0, 5);
    } else if (mDate.length >= 16) {
      matchTimeInput = mDate.slice(11, 16);
    }
  }

  return {
    match,
    rcbTeam,
    allTeams,
    tournaments,
    tournamentTeams,
    matchDateInput,
    matchTimeInput,
  };
}

router.get('/matches/create', (_req, res) => {
  res.render('backend/matches/form', buildMatchFormLocals(null));
});

router.post('/matches', (req, res) => {
  const rcbId = store.rcbTeam?.id ?? 1;
  const tournamentId = Number(req.body?.tournament_id || 0);
  const team1Id = Number(req.body?.team_a_id || 0);
  const team2Id = Number(req.body?.team_b_id || 0);
  const matchDate = String(req.body?.match_date ?? '').trim();

  if (!tournamentId || !store.tournamentsById.has(tournamentId)) {
    setAdminFlash(res, { error: 'Please select a tournament first.' });
    res.redirect(303, '/admin/matches/create');
    return;
  }
  if (!team1Id || !team2Id || team1Id === team2Id) {
    setAdminFlash(res, { error: 'Please select two distinct teams for Team 1 and Team 2.' });
    res.redirect(303, '/admin/matches/create');
    return;
  }
  if (team1Id !== rcbId && team2Id !== rcbId) {
    setAdminFlash(res, { error: 'One of the two selected teams must be Real Challenger Boys.' });
    res.redirect(303, '/admin/matches/create');
    return;
  }
  if (!matchDate) {
    setAdminFlash(res, { error: 'Match date is required.' });
    res.redirect(303, '/admin/matches/create');
    return;
  }

  const created = store.createMatch({
    team_1_id: team1Id,
    team_2_id: team2Id,
    tournament_id: tournamentId,
    match_name: req.body?.match_name ? String(req.body.match_name) : null,
    venue: req.body?.venue ? String(req.body.venue) : null,
    match_date: matchDate,
    match_time: req.body?.match_time ? String(req.body.match_time) : null,
    status: req.body?.status ? String(req.body.status) : 'upcoming',
    match_info: req.body?.match_info ? String(req.body.match_info) : null,
  });

  setAdminFlash(res, {
    success: `Match #${created.match_number} created.`,
  });
  res.redirect(303, '/admin/matches');
});

router.get('/matches/:id/edit', (req, res) => {
  const match = store.matchesById.get(Number(req.params.id));
  if (!match) {
    setAdminFlash(res, { error: 'Match not found.' });
    res.redirect('/admin/matches');
    return;
  }
  res.render('backend/matches/form', buildMatchFormLocals(match));
});

router.post('/matches/:id', (req, res) => {
  const id = Number(req.params.id);
  const rcbId = store.rcbTeam?.id ?? 1;
  const tournamentId = Number(req.body?.tournament_id || 0);
  const team1Id = Number(req.body?.team_a_id || 0);
  const team2Id = Number(req.body?.team_b_id || 0);
  const matchDate = String(req.body?.match_date ?? '').trim();

  if (!tournamentId || !store.tournamentsById.has(tournamentId)) {
    setAdminFlash(res, { error: 'Please select a tournament first.' });
    res.redirect(303, `/admin/matches/${id}/edit`);
    return;
  }
  if (!team1Id || !team2Id || team1Id === team2Id || (team1Id !== rcbId && team2Id !== rcbId)) {
    setAdminFlash(res, { error: 'Please select Real Challenger Boys and a distinct opponent team.' });
    res.redirect(303, `/admin/matches/${id}/edit`);
    return;
  }

  const updated = store.updateMatch(id, {
    team_1_id: team1Id,
    team_2_id: team2Id,
    tournament_id: tournamentId,
    match_name: req.body?.match_name ? String(req.body.match_name) : null,
    venue: req.body?.venue ? String(req.body.venue) : null,
    match_date: matchDate,
    match_time: req.body?.match_time ? String(req.body.match_time) : null,
    status: req.body?.status ? String(req.body.status) : 'upcoming',
    match_info: req.body?.match_info ? String(req.body.match_info) : null,
  });
  if (!updated) {
    setAdminFlash(res, { error: 'Match not found.' });
  } else {
    setAdminFlash(res, { success: `Match #${updated.match_number ?? updated.id} updated.` });
  }
  res.redirect(303, '/admin/matches');
});

router.post('/matches/:id/delete', (req, res) => {
  const ok = store.deleteMatch(Number(req.params.id));
  setAdminFlash(res, ok ? { success: 'Match deleted.' } : { error: 'Match not found.' });
  res.redirect(303, '/admin/matches');
});

// ========================
// SQUADS
// ========================
router.get('/squads', (req, res) => {
  const filterSearch = String(req.query.search ?? req.query.q ?? '').trim();
  const filterStatus = String(req.query.status ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const qLower = filterSearch.toLowerCase();

  const list = [...store.matches]
    .sort((a, b) => (b.match_number ?? 0) - (a.match_number ?? 0) || b.id - a.id)
    .filter((m) => {
      if (filterStatus && m.status !== filterStatus) return false;
      if (!qLower) return true;
      return (
        String(m.match_name ?? '').toLowerCase().includes(qLower) ||
        String(m.opponent_name ?? '').toLowerCase().includes(qLower) ||
        String(m.match_number ?? '').includes(qLower)
      );
    })
    .map((match) => {
      const split = store.getMatchSquadSplit(match.id);
      const tr = match.tournament_id ? store.tournamentsById.get(match.tournament_id) : undefined;
      return {
        match,
        tournamentName: tr?.name || null,
        oppName: store.getDisplayOpponentName(match, 'en'),
        rcbCount: split.rcb.length,
        oppCount: split.opponent.length,
      };
    });

  const matches = paginate(list, req.query.page, filterLimit, '/admin/squads', req.query as Record<string, unknown>);
  res.render('backend/squads/index', {
    matches,
    filterLimit,
    filterStatus,
    filterSearch,
  });
});

router.get('/squads/create', (_req, res) => {
  const tournaments = [...store.tournaments].sort(sortTournamentsNewestFirst);
  const rcbTeam = store.rcbTeam ?? store.teams[0] ?? null;
  const rcbId = rcbTeam?.id ?? 1;

  const tournamentMatches: Record<string, Array<{
    id: number;
    match_number: number | null;
    name: string;
    opponent_team_id: number | null;
    opponent_name: string;
    squad_team_ids: number[];
  }>> = {};

  for (const m of store.matches) {
    const key = String(m.tournament_id || '0');
    if (!tournamentMatches[key]) tournamentMatches[key] = [];
    const split = store.getMatchSquadSplit(m.id);
    const squadTeamIds: number[] = [];
    if (split.rcb.length > 0) squadTeamIds.push(rcbId);
    if (split.opponent.length > 0 && m.opponent_team_id) squadTeamIds.push(m.opponent_team_id);

    tournamentMatches[key].push({
      id: m.id,
      match_number: m.match_number,
      name: m.match_name || `RCB vs ${store.getDisplayOpponentName(m, 'en')}`,
      opponent_team_id: m.opponent_team_id,
      opponent_name: store.getDisplayOpponentName(m, 'en'),
      squad_team_ids: squadTeamIds,
    });
  }

  const playersByTeam: Record<string, Array<{ id: number; name: string; role: string | null }>> = {};
  for (const p of store.players) {
    const tid = String(p.team_id || rcbId);
    if (!playersByTeam[tid]) playersByTeam[tid] = [];
    playersByTeam[tid].push({ id: p.id, name: p.name, role: p.role });
  }

  res.render('backend/squads/create', {
    tournaments,
    tournamentMatches,
    playersByTeam,
    rcbTeam,
  });
});

router.post('/squads', (req, res) => {
  const matchId = Number(req.body?.match_id || 0);
  const match = store.matchesById.get(matchId);
  if (!match) {
    setAdminFlash(res, { error: 'Please select a valid match.' });
    res.redirect(303, '/admin/squads/create');
    return;
  }

  const playerIds = parseIdArray(req.body?.player_ids ?? req.body?.['player_ids[]']);
  const split = store.getMatchSquadSplit(matchId);
  const rcbId = store.rcbTeam?.id ?? 1;
  const firstPlayer = playerIds.length ? store.playersById.get(playerIds[0]) : undefined;
  const isRcb = !firstPlayer || firstPlayer.team_id === rcbId || firstPlayer.team_id === null;

  const newEntries = playerIds.map((pid) => ({ player_id: pid, squad_type: 'playing' as const }));
  const existingRcb = split.rcb.map((s) => ({
    player_id: s.player_id,
    squad_type: (s.squad_type === 'extra' ? 'extra' : 'playing') as 'playing' | 'extra',
  }));
  const existingOpp = split.opponent.map((s) => ({
    player_id: s.player_id,
    squad_type: (s.squad_type === 'extra' ? 'extra' : 'playing') as 'playing' | 'extra',
  }));

  store.saveMatchSquad(matchId, isRcb ? newEntries : existingRcb, isRcb ? existingOpp : newEntries);
  setAdminFlash(res, { success: `Squad saved for Match #${match.match_number ?? match.id}.` });
  res.redirect(303, `/admin/squads/${matchId}/edit?team=${isRcb ? 'rcb' : 'opponent'}`);
});

router.get('/squads/:id/edit', (req, res) => {
  const match = store.matchesById.get(Number(req.params.id));
  if (!match) {
    setAdminFlash(res, { error: 'Match not found.' });
    res.redirect('/admin/squads');
    return;
  }

  const rcbId = store.rcbTeam?.id ?? 1;
  const rcbName = store.rcbTeam?.name || 'Real Challenger Boys';
  const oppId = match.opponent_team_id ?? store.teams.find((tm) => tm.name === match.opponent_name)?.id ?? null;
  const oppName = store.getDisplayOpponentName(match, 'en');
  const tournament = match.tournament_id ? store.tournamentsById.get(match.tournament_id) : undefined;
  const split = store.getMatchSquadSplit(match.id);

  const byIdUnique = (list: typeof store.players) => {
    const seen = new Set<number>();
    return list.filter((p) => {
      if (seen.has(p.id)) return false;
      seen.add(p.id);
      return true;
    });
  };

  const rcbPool = byIdUnique([
    ...split.rcb.map((s) => s.player),
    ...store.players.filter((p) => p.team_id === rcbId || p.team_id === null),
  ]).sort((a, b) => a.name.localeCompare(b.name));

  let oppPool = byIdUnique([
    ...split.opponent.map((s) => s.player),
    ...(oppId ? store.players.filter((p) => p.team_id === oppId) : []),
  ]);
  if (oppPool.length === 0) {
    oppPool = store.players.filter((p) => p.team_id !== rcbId);
  }
  oppPool.sort((a, b) => a.name.localeCompare(b.name));

  const rcbLogo = store.getRcbLogoUrl();
  const oppLogo = store.getOpponentLogoUrl(match);
  const oppTeam = oppId ? store.teamsById.get(oppId) : undefined;

  const teamPanels = [
    {
      key: 'rcb',
      name: rcbName,
      shortName: store.rcbTeam?.short_name || 'RCB',
      logo: rcbLogo,
      players: rcbPool,
      selected: split.rcb.filter((s) => s.squad_type !== 'extra').map((s) => s.player_id),
      extras: split.rcb.filter((s) => s.squad_type === 'extra').map((s) => s.player_id),
    },
    {
      key: 'opponent',
      name: oppName,
      shortName: oppTeam?.short_name || match.opponent_short_name || oppName.slice(0, 2).toUpperCase(),
      logo: oppLogo,
      players: oppPool,
      selected: split.opponent.filter((s) => s.squad_type !== 'extra').map((s) => s.player_id),
      extras: split.opponent.filter((s) => s.squad_type === 'extra').map((s) => s.player_id),
    },
  ];

  const requestedTeam = String(req.query.team ?? req.query.tab ?? 'rcb');
  const firstPanelKey = requestedTeam === 'opponent' ? 'opponent' : 'rcb';

  res.render('backend/squads/form', {
    match,
    oppName,
    tournamentName: tournament?.name ?? null,
    firstPanelKey,
    teamPanels,
  });
});

router.post('/squads/:id', (req, res) => {
  const matchId = Number(req.params.id);
  const match = store.matchesById.get(matchId);
  if (!match) {
    setAdminFlash(res, { error: 'Match not found.' });
    res.redirect('/admin/squads');
    return;
  }

  const rcbSelected = parseIdArray(req.body?.squad?.rcb ?? req.body?.['squad[rcb][]']);
  const rcbExtras = parseIdArray(req.body?.extras?.rcb ?? req.body?.['extras[rcb][]']);
  const oppSelected = parseIdArray(req.body?.squad?.opponent ?? req.body?.['squad[opponent][]']);
  const oppExtras = parseIdArray(req.body?.extras?.opponent ?? req.body?.['extras[opponent][]']);

  const rcbEntries = [
    ...rcbSelected.map((id) => ({ player_id: id, squad_type: 'playing' as const })),
    ...rcbExtras.map((id) => ({ player_id: id, squad_type: 'extra' as const })),
  ];
  const oppEntries = [
    ...oppSelected.map((id) => ({ player_id: id, squad_type: 'playing' as const })),
    ...oppExtras.map((id) => ({ player_id: id, squad_type: 'extra' as const })),
  ];

  store.saveMatchSquad(matchId, rcbEntries, oppEntries);
  const activeTab = req.body?.active_team_tab === 'opponent' ? 'opponent' : 'rcb';

  setAdminFlash(res, {
    success: `Saved squad for Match #${match.match_number ?? match.id} (${rcbEntries.length} Real Challenger Boys, ${oppEntries.length} ${store.getDisplayOpponentName(match, 'en')}).`,
  });
  res.redirect(303, `/admin/squads/${matchId}/edit?team=${activeTab}`);
});

router.post('/squads/:id/delete', (req, res) => {
  const ok = store.deleteMatchSquad(Number(req.params.id));
  setAdminFlash(res, ok ? { success: 'Squad cleared.' } : { error: 'No squad records found.' });
  res.redirect(303, '/admin/squads');
});

// ========================
// PLAYERS
// ========================
function filterPlayersList(query: Request['query']) {
  const search = String(query.search ?? '').trim().toLowerCase();
  const role = String(query.role ?? '').trim();
  const team = String(query.team ?? '').trim();
  const status = String(query.status ?? '').trim();

  return [...store.players]
    .sort((a, b) => b.id - a.id)
    .filter((p) => {
      if (role && p.role !== role) return false;
      if (team && String(p.team_id ?? '') !== team) return false;
      if (status === '1' && !normalizeBool(p.status)) return false;
      if (status === '0' && normalizeBool(p.status)) return false;
      if (!search) return true;
      return (
        p.name.toLowerCase().includes(search) ||
        String(p.name_bn ?? '').toLowerCase().includes(search) ||
        String(p.player_tag ?? '').toLowerCase().includes(search)
      );
    });
}

router.get('/players', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterRole = String(req.query.role ?? '').trim();
  const filterTeam = String(req.query.team ?? '').trim();
  const filterStatus = String(req.query.status ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);

  const players = paginate(filterPlayersList(req.query), req.query.page, filterLimit, '/admin/players', req.query as Record<string, unknown>);
  const teams = [...store.teams].sort((a, b) => a.name.localeCompare(b.name));
  const exp = new URLSearchParams();
  if (filterSearch) exp.set('search', filterSearch);
  if (filterRole) exp.set('role', filterRole);
  if (filterTeam) exp.set('team', filterTeam);
  if (filterStatus) exp.set('status', filterStatus);

  res.render('backend/players/index', {
    players,
    teams,
    filterLimit,
    filterRole,
    filterTeam,
    filterStatus,
    filterSearch,
    exportQuery: exp.toString(),
  });
});

router.get('/players/export', (req, res) => {
  const rows = filterPlayersList(req.query);
  const lines = [
    ['ID', 'Name', 'Name BN', 'Role', 'Jersey', 'Matches', 'Runs', 'Wickets'].join(','),
    ...rows.map((p) =>
      [p.id, p.name, p.name_bn ?? '', p.role ?? '', p.jersey_number ?? '', p.matches_played, p.runs, p.wickets]
        .map(csvEscape)
        .join(','),
    ),
  ];
  res.setHeader('Content-Type', 'text/csv; charset=UTF-8');
  res.setHeader('Content-Disposition', 'attachment; filename="players.csv"');
  res.send(lines.join('\n'));
});

router.get('/players/create', (_req, res) => {
  const teams = [...store.teams].sort((a, b) => a.name.localeCompare(b.name));
  res.render('backend/players/form', { player: null, teams, rcbId: store.rcbTeam?.id ?? 1 });
});

router.post('/players', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (!name) {
    setAdminFlash(res, { error: 'Player name is required.' });
    res.redirect(303, '/admin/players/create');
    return;
  }
  const created = store.savePlayer(null, {
    name,
    name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
    team_id: req.body?.team_id ? Number(req.body.team_id) : (store.rcbTeam?.id ?? 1),
    role: req.body?.role ? String(req.body.role) : 'Batsman',
    jersey_number: req.body?.jersey_number ? Number(req.body.jersey_number) : null,
    date_of_birth: req.body?.date_of_birth ? String(req.body.date_of_birth) : null,
    nationality: req.body?.nationality ? String(req.body.nationality) : 'Bangladesh',
    player_tag: req.body?.player_tag ? String(req.body.player_tag) : null,
    batting_style: req.body?.batting_style ? String(req.body.batting_style) : null,
    bowling_style: req.body?.bowling_style ? String(req.body.bowling_style) : null,
    bio: req.body?.bio ? String(req.body.bio) : null,
    bio_bn: req.body?.bio_bn ? String(req.body.bio_bn) : null,
    status: req.body?.status === '1' || req.body?.status === 'on' ? 1 : 0,
    frontend_show: req.body?.frontend_show === '1' || req.body?.frontend_show === 'on' ? 1 : 0,
  });
  setAdminFlash(res, { success: `Player "${created.name}" created.` });
  res.redirect(303, '/admin/players');
});

router.get('/players/:id/edit', (req, res) => {
  const player = store.playersById.get(Number(req.params.id));
  if (!player) {
    res.redirect('/admin/players');
    return;
  }
  const teams = [...store.teams].sort((a, b) => a.name.localeCompare(b.name));
  res.render('backend/players/form', { player, teams, rcbId: store.rcbTeam?.id ?? 1 });
});

router.post('/players/:id', (req, res) => {
  const id = Number(req.params.id);
  const name = String(req.body?.name ?? '').trim();
  if (!name || !store.playersById.has(id)) {
    res.redirect(303, '/admin/players');
    return;
  }
  store.savePlayer(id, {
    name,
    name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
    team_id: req.body?.team_id ? Number(req.body.team_id) : (store.rcbTeam?.id ?? 1),
    role: req.body?.role ? String(req.body.role) : 'Batsman',
    jersey_number: req.body?.jersey_number ? Number(req.body.jersey_number) : null,
    date_of_birth: req.body?.date_of_birth ? String(req.body.date_of_birth) : null,
    nationality: req.body?.nationality ? String(req.body.nationality) : 'Bangladesh',
    player_tag: req.body?.player_tag ? String(req.body.player_tag) : null,
    batting_style: req.body?.batting_style ? String(req.body.batting_style) : null,
    bowling_style: req.body?.bowling_style ? String(req.body.bowling_style) : null,
    bio: req.body?.bio ? String(req.body.bio) : null,
    bio_bn: req.body?.bio_bn ? String(req.body.bio_bn) : null,
    status: req.body?.status === '1' || req.body?.status === 'on' ? 1 : 0,
    frontend_show: req.body?.frontend_show === '1' || req.body?.frontend_show === 'on' ? 1 : 0,
  });
  setAdminFlash(res, { success: 'Player updated.' });
  res.redirect(303, '/admin/players');
});

router.post('/players/:id/delete', (req, res) => {
  store.deletePlayer(Number(req.params.id));
  setAdminFlash(res, { success: 'Player deleted.' });
  res.redirect(303, '/admin/players');
});

// ========================
// TEAMS
// ========================
router.get('/teams', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const qLower = filterSearch.toLowerCase();

  const sorted = [...store.teams]
    .filter((tm) => !qLower || tm.name.toLowerCase().includes(qLower) || String(tm.name_bn ?? '').toLowerCase().includes(qLower))
    .sort((a, b) => (normalizeBool(b.is_rcb) ? 1 : 0) - (normalizeBool(a.is_rcb) ? 1 : 0) || a.name.localeCompare(b.name));

  const teams = paginate(sorted, req.query.page, filterLimit, '/admin/teams', req.query as Record<string, unknown>);
  res.render('backend/teams/index', { teams, filterLimit, filterSearch });
});

router.get('/teams/create', (_req, res) => {
  res.render('backend/teams/form', { team: null });
});

router.post('/teams', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (!name) {
    res.redirect(303, '/admin/teams/create');
    return;
  }
  store.saveTeam(null, {
    name,
    name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
    short_name: req.body?.short_name ? String(req.body.short_name) : null,
    short_name_bn: req.body?.short_name_bn ? String(req.body.short_name_bn) : null,
    location: req.body?.location ? String(req.body.location) : null,
    status: req.body?.status === '1' || req.body?.status === 'on',
  });
  setAdminFlash(res, { success: 'Team saved.' });
  res.redirect(303, '/admin/teams');
});

router.get('/teams/:id/edit', (req, res) => {
  const team = store.teamsById.get(Number(req.params.id));
  if (!team) {
    res.redirect('/admin/teams');
    return;
  }
  res.render('backend/teams/form', { team });
});

router.post('/teams/:id', (req, res) => {
  const id = Number(req.params.id);
  const name = String(req.body?.name ?? '').trim();
  if (!name || !store.teamsById.has(id)) {
    res.redirect(303, '/admin/teams');
    return;
  }
  store.saveTeam(id, {
    name,
    name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
    short_name: req.body?.short_name ? String(req.body.short_name) : null,
    short_name_bn: req.body?.short_name_bn ? String(req.body.short_name_bn) : null,
    location: req.body?.location ? String(req.body.location) : null,
    status: req.body?.status === '1' || req.body?.status === 'on',
  });
  setAdminFlash(res, { success: 'Team updated.' });
  res.redirect(303, '/admin/teams');
});

router.post('/teams/:id/delete', (req, res) => {
  const ok = store.deleteTeam(Number(req.params.id));
  setAdminFlash(res, ok ? { success: 'Team deleted.' } : { error: 'Cannot delete this team.' });
  res.redirect(303, '/admin/teams');
});

// ========================
// SCOREBOARDS & LIVE SCORING
// ========================
router.get('/scoreboard', (_req, res) => {
  res.redirect(302, '/admin/scoreboards');
});

router.get('/scoreboards', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterStatus = String(req.query.status ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const list = filterMatchesList(req.query).map((match) => ({
    match,
    oppName: store.getDisplayOpponentName(match, 'en'),
  }));
  const matches = paginate(list, req.query.page, filterLimit, '/admin/scoreboards', req.query as Record<string, unknown>);
  res.render('backend/scoreboards/index', { matches, filterLimit, filterStatus, filterSearch });
});

router.get('/scoreboards/create', (_req, res) => {
  const matches = [...store.matches]
    .sort((a, b) => (b.match_number ?? 0) - (a.match_number ?? 0) || b.id - a.id)
    .map((m) => ({
      id: m.id,
      label: `#${m.match_number ?? m.id} — ${m.match_name || ('RCB vs ' + store.getDisplayOpponentName(m, 'en'))}`,
    }));
  res.render('backend/scoreboards/create', { matches });
});

router.get('/scoreboards/:id/edit', (req, res) => {
  const match = store.matchesById.get(Number(req.params.id));
  if (!match) {
    res.redirect('/admin/scoreboards');
    return;
  }
  const side = String(req.query.team ?? 'rcb');
  res.render('backend/scoreboards/form', {
    match,
    side,
    oppName: store.getDisplayOpponentName(match, 'en'),
    rcbTeam: store.rcbTeam ?? null,
    oppTeam: store.getMatchOpponentTeam(match) ?? null,
  });
});

router.post('/scoreboards/:id', (req, res) => {
  const id = Number(req.params.id);
  const match = store.matchesById.get(id);
  if (!match) {
    res.redirect(303, '/admin/scoreboards');
    return;
  }
  match.rcb_score = req.body?.rcb_score ? String(req.body.rcb_score) : null;
  match.rcb_overs = req.body?.rcb_overs ? String(req.body.rcb_overs) : null;
  match.opponent_score = req.body?.opponent_score ? String(req.body.opponent_score) : null;
  match.opponent_overs = req.body?.opponent_overs ? String(req.body.opponent_overs) : null;
  match.toss_winner_id = req.body?.toss_winner_id ? Number(req.body.toss_winner_id) : null;
  match.toss_elected = req.body?.toss_elected ? String(req.body.toss_elected) : null;
  if (req.body?.status) match.status = String(req.body.status);
  match.result_text = req.body?.result_text ? String(req.body.result_text) : null;
  if (req.body?.first_team_side === 'opponent' || req.body?.first_team_side === 'rcb') {
    match.first_team_side = req.body.first_team_side;
  }
  match.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
  store.rebuildIndexes();
  store.saveSeed();
  setAdminFlash(res, { success: 'Scoreboard updated.' });
  res.redirect(303, `/admin/scoreboards/${id}/edit?team=${req.body?.side || 'summary'}`);
});

router.get('/live-scoring', (req, res) => {
  const activeMatches = store.matches.filter((m) => m.status === 'live' || m.status === 'upcoming');
  const liveCount = activeMatches.filter((m) => m.status === 'live').length;
  const upcomingCount = activeMatches.filter((m) => m.status === 'upcoming').length;
  const list = [...activeMatches]
    .sort(
      (a, b) =>
        (a.status === 'live' ? 0 : 1) - (b.status === 'live' ? 0 : 1) ||
        String(b.match_date ?? '').localeCompare(String(a.match_date ?? '')) ||
        (b.match_number ?? b.id) - (a.match_number ?? a.id),
    )
    .map((match) => {
      const oppTeam = store.getMatchOpponentTeam(match);
      return {
        match,
        oppName: store.getDisplayOpponentName(match, 'en'),
        oppShortName: oppTeam?.short_name || match.opponent_short_name || null,
        oppLogo: store.getOpponentLogoUrl(match),
        tournamentName: match.tournament_id ? store.tournamentsById.get(match.tournament_id)?.name || null : null,
        firstSide: store.getFirstBattingSide(match),
      };
    });
  const matches = paginate(list, req.query.page, 12, '/admin/live-scoring', req.query as Record<string, unknown>);
  res.render('backend/live-scores/index', {
    matches,
    liveCount,
    upcomingCount,
    rcbLogo: store.getRcbLogoUrl(),
    rcbShortName: store.rcbTeam?.short_name || 'RCB',
    rcbFullName: store.rcbTeam?.name || 'Real Challenger Boys',
  });
});

// ========================
// NEWS / GALLERY / SPONSORS / FAQS / SLIDERS / ROLE ICONS / LOCATIONS / APPLICATIONS / PAGES
// ========================
router.get('/news', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const q = filterSearch.toLowerCase();
  const sorted = [...store.newsPosts]
    .filter((n) => !q || n.title.toLowerCase().includes(q) || String(n.title_bn ?? '').toLowerCase().includes(q))
    .sort((a, b) => String(b.published_at ?? '').localeCompare(String(a.published_at ?? '')) || b.id - a.id);
  const posts = paginate(sorted, req.query.page, filterLimit, '/admin/news', req.query as Record<string, unknown>);
  res.render('backend/news/index', { posts, filterLimit, filterSearch });
});

router.get('/news/create', (_req, res) => {
  res.render('backend/news/form', { post: null, todayDate: new Date().toISOString().slice(0, 10) });
});

router.post('/news', (req, res) => {
  const title = String(req.body?.title ?? '').trim();
  if (!title) {
    res.redirect(303, '/admin/news/create');
    return;
  }
  store.saveNewsPost(null, {
    title,
    title_bn: req.body?.title_bn ? String(req.body.title_bn) : null,
    excerpt: req.body?.excerpt ? String(req.body.excerpt) : null,
    excerpt_bn: req.body?.excerpt_bn ? String(req.body.excerpt_bn) : null,
    content: req.body?.content ? String(req.body.content) : null,
    content_bn: req.body?.content_bn ? String(req.body.content_bn) : null,
    published_at: req.body?.published_at ? String(req.body.published_at) : null,
  });
  setAdminFlash(res, { success: 'News saved.' });
  res.redirect(303, '/admin/news');
});

router.get('/news/:id/edit', (req, res) => {
  const post = store.newsPosts.find((n) => n.id === Number(req.params.id)) || null;
  if (!post) {
    res.redirect('/admin/news');
    return;
  }
  res.render('backend/news/form', { post, todayDate: new Date().toISOString().slice(0, 10) });
});

router.post('/news/:id', (req, res) => {
  const id = Number(req.params.id);
  const title = String(req.body?.title ?? '').trim();
  if (title) {
    store.saveNewsPost(id, {
      title,
      title_bn: req.body?.title_bn ? String(req.body.title_bn) : null,
      excerpt: req.body?.excerpt ? String(req.body.excerpt) : null,
      excerpt_bn: req.body?.excerpt_bn ? String(req.body.excerpt_bn) : null,
      content: req.body?.content ? String(req.body.content) : null,
      content_bn: req.body?.content_bn ? String(req.body.content_bn) : null,
      published_at: req.body?.published_at ? String(req.body.published_at) : null,
    });
    setAdminFlash(res, { success: 'News updated.' });
  }
  res.redirect(303, '/admin/news');
});

router.post('/news/:id/delete', (req, res) => {
  store.deleteNewsPost(Number(req.params.id));
  setAdminFlash(res, { success: 'News deleted.' });
  res.redirect(303, '/admin/news');
});

router.get('/gallery', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterType = String(req.query.type ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const q = filterSearch.toLowerCase();
  const sorted = [...store.galleryPhotos]
    .filter((g) => (!filterType || g.type === filterType) && (!q || String(g.title ?? '').toLowerCase().includes(q)))
    .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || b.id - a.id);
  const photos = paginate(sorted, req.query.page, filterLimit, '/admin/gallery', req.query as Record<string, unknown>);
  res.render('backend/gallery/index', { photos, filterLimit, filterType, filterSearch });
});

router.get('/gallery/create', (_req, res) => {
  res.render('backend/gallery/form', { photo: null, todayDate: new Date().toISOString().slice(0, 10) });
});

router.post('/gallery', (req, res) => {
  store.saveGalleryItem(null, {
    type: String(req.body?.type || 'photo'),
    title: req.body?.title ? String(req.body.title) : null,
    title_bn: req.body?.title_bn ? String(req.body.title_bn) : null,
    video_code: req.body?.video_code ? String(req.body.video_code) : null,
    image: req.body?.image ? String(req.body.image) : null,
    date: req.body?.date ? String(req.body.date) : null,
    sort_order: Number(req.body?.sort_order ?? 0),
  });
  setAdminFlash(res, { success: 'Gallery item saved.' });
  res.redirect(303, '/admin/gallery');
});

router.get('/gallery/:id/edit', (req, res) => {
  const photo = store.galleryPhotos.find((g) => g.id === Number(req.params.id)) || null;
  if (!photo) {
    res.redirect('/admin/gallery');
    return;
  }
  res.render('backend/gallery/form', { photo, todayDate: new Date().toISOString().slice(0, 10) });
});

router.post('/gallery/:id', (req, res) => {
  store.saveGalleryItem(Number(req.params.id), {
    type: String(req.body?.type || 'photo'),
    title: req.body?.title ? String(req.body.title) : null,
    title_bn: req.body?.title_bn ? String(req.body.title_bn) : null,
    video_code: req.body?.video_code ? String(req.body.video_code) : null,
    image: req.body?.image ? String(req.body.image) : null,
    date: req.body?.date ? String(req.body.date) : null,
    sort_order: Number(req.body?.sort_order ?? 0),
  });
  setAdminFlash(res, { success: 'Gallery item updated.' });
  res.redirect(303, '/admin/gallery');
});

router.post('/gallery/:id/delete', (req, res) => {
  store.deleteGalleryItem(Number(req.params.id));
  setAdminFlash(res, { success: 'Deleted.' });
  res.redirect(303, '/admin/gallery');
});

router.get('/sponsors', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const q = filterSearch.toLowerCase();
  const sorted = [...store.sponsors]
    .filter((s) => !q || s.name.toLowerCase().includes(q))
    .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
  const sponsors = paginate(sorted, req.query.page, filterLimit, '/admin/sponsors', req.query as Record<string, unknown>);
  res.render('backend/sponsors/index', { sponsors, filterLimit, filterSearch });
});

router.get('/sponsors/create', (_req, res) => {
  res.render('backend/sponsors/form', { sponsor: null });
});

router.post('/sponsors', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (name) {
    store.saveSponsor(null, {
      name,
      name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
      website: req.body?.website ? String(req.body.website) : null,
      sort_order: Number(req.body?.sort_order ?? 0),
    });
    setAdminFlash(res, { success: 'Sponsor saved.' });
  }
  res.redirect(303, '/admin/sponsors');
});

router.get('/sponsors/:id/edit', (req, res) => {
  const sponsor = store.sponsors.find((s) => s.id === Number(req.params.id)) || null;
  if (!sponsor) {
    res.redirect('/admin/sponsors');
    return;
  }
  res.render('backend/sponsors/form', { sponsor });
});

router.post('/sponsors/:id', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (name) {
    store.saveSponsor(Number(req.params.id), {
      name,
      name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
      website: req.body?.website ? String(req.body.website) : null,
      sort_order: Number(req.body?.sort_order ?? 0),
    });
    setAdminFlash(res, { success: 'Sponsor updated.' });
  }
  res.redirect(303, '/admin/sponsors');
});

router.post('/sponsors/:id/delete', (req, res) => {
  store.deleteSponsor(Number(req.params.id));
  setAdminFlash(res, { success: 'Deleted.' });
  res.redirect(303, '/admin/sponsors');
});

router.get('/faqs', (req, res) => {
  const faqs = paginate([...store.faqs].sort((a, b) => a.id - b.id), req.query.page, 10, '/admin/faqs', req.query as Record<string, unknown>);
  res.render('backend/faqs/index', { faqs });
});

router.get('/faqs/create', (_req, res) => {
  res.render('backend/faqs/form', { faq: null });
});

router.post('/faqs', (req, res) => {
  const question = String(req.body?.question ?? '').trim();
  const answer = String(req.body?.answer ?? '').trim();
  if (question && answer) store.saveFaq(null, { question, answer });
  setAdminFlash(res, { success: 'FAQ saved.' });
  res.redirect(303, '/admin/faqs');
});

router.get('/faqs/:id/edit', (req, res) => {
  const faq = store.faqs.find((f) => f.id === Number(req.params.id)) || null;
  if (!faq) {
    res.redirect('/admin/faqs');
    return;
  }
  res.render('backend/faqs/form', { faq });
});

router.post('/faqs/:id', (req, res) => {
  const question = String(req.body?.question ?? '').trim();
  const answer = String(req.body?.answer ?? '').trim();
  if (question && answer) store.saveFaq(Number(req.params.id), { question, answer });
  setAdminFlash(res, { success: 'FAQ updated.' });
  res.redirect(303, '/admin/faqs');
});

router.post('/faqs/:id/delete', (req, res) => {
  store.deleteFaq(Number(req.params.id));
  res.redirect(303, '/admin/faqs');
});

router.get('/locations', (req, res) => {
  const tab = req.query.tab === 'thana' ? 'thana' : 'district';
  const filterSearch = String(req.query.search ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const q = filterSearch.toLowerCase();
  const list = [...store.locations]
    .filter((l) => l.type === tab && (!q || l.name.toLowerCase().includes(q) || String(l.name_bn ?? '').toLowerCase().includes(q)))
    .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.name.localeCompare(b.name));
  const locations = paginate(list, req.query.page, filterLimit, '/admin/locations', req.query as Record<string, unknown>);
  res.render('backend/locations/index', { locations, tab, filterLimit, filterSearch });
});

router.get('/locations/create', (req, res) => {
  const parents = store.locations.filter((l) => l.type === 'district');
  res.render('backend/locations/form', {
    locationItem: null,
    parents,
    defaultType: req.query.type === 'thana' ? 'thana' : 'district',
  });
});

router.post('/locations', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (name) {
    store.saveLocation(null, {
      name,
      name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
      type: req.body?.type === 'thana' ? 'thana' : 'district',
      parent_id: req.body?.parent_id ? Number(req.body.parent_id) : null,
      sort_order: Number(req.body?.sort_order ?? 0),
    });
    setAdminFlash(res, { success: 'Location saved.' });
  }
  res.redirect(303, `/admin/locations?tab=${req.body?.type === 'thana' ? 'thana' : 'district'}`);
});

router.get('/locations/:id/edit', (req, res) => {
  const locationItem = store.locationsById.get(Number(req.params.id)) || null;
  if (!locationItem) {
    res.redirect('/admin/locations');
    return;
  }
  const parents = store.locations.filter((l) => l.type === 'district');
  res.render('backend/locations/form', { locationItem, parents, defaultType: locationItem.type });
});

router.post('/locations/:id', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (name) {
    store.saveLocation(Number(req.params.id), {
      name,
      name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
      type: req.body?.type === 'thana' ? 'thana' : 'district',
      parent_id: req.body?.parent_id ? Number(req.body.parent_id) : null,
      sort_order: Number(req.body?.sort_order ?? 0),
    });
    setAdminFlash(res, { success: 'Location updated.' });
  }
  res.redirect(303, `/admin/locations?tab=${req.body?.type === 'thana' ? 'thana' : 'district'}`);
});

router.post('/locations/:id/delete', (req, res) => {
  store.deleteLocation(Number(req.params.id));
  res.redirect(303, '/admin/locations');
});

router.get('/sliders', (req, res) => {
  const list = [...store.sliders].sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
  const sliders = paginate(list, req.query.page, 10, '/admin/sliders', req.query as Record<string, unknown>);
  res.render('backend/sliders/index', { sliders });
});

router.get('/sliders/create', (_req, res) => {
  res.render('backend/sliders/form', { slider: null });
});

router.post('/sliders', (req, res) => {
  store.saveSlider(null, {
    title: req.body?.title ? String(req.body.title) : null,
    title_bn: req.body?.title_bn ? String(req.body.title_bn) : null,
    image: req.body?.image ? String(req.body.image) : '/images/logo.png',
    sort_order: Number(req.body?.sort_order ?? 0),
    is_active: req.body?.is_active === '1' || req.body?.is_active === 'on' ? 1 : 0,
  });
  setAdminFlash(res, { success: 'Slider saved.' });
  res.redirect(303, '/admin/sliders');
});

router.get('/sliders/:id/edit', (req, res) => {
  const slider = store.sliders.find((s) => s.id === Number(req.params.id)) || null;
  if (!slider) {
    res.redirect('/admin/sliders');
    return;
  }
  res.render('backend/sliders/form', { slider });
});

router.post('/sliders/:id', (req, res) => {
  store.saveSlider(Number(req.params.id), {
    title: req.body?.title ? String(req.body.title) : null,
    title_bn: req.body?.title_bn ? String(req.body.title_bn) : null,
    image: req.body?.image ? String(req.body.image) : '/images/logo.png',
    sort_order: Number(req.body?.sort_order ?? 0),
    is_active: req.body?.is_active === '1' || req.body?.is_active === 'on' ? 1 : 0,
  });
  setAdminFlash(res, { success: 'Slider updated.' });
  res.redirect(303, '/admin/sliders');
});

router.post('/sliders/:id/delete', (req, res) => {
  store.deleteSlider(Number(req.params.id));
  res.redirect(303, '/admin/sliders');
});

router.get('/role-icons', (req, res) => {
  const list = [...store.roleIcons].sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
  const icons = paginate(list, req.query.page, 10, '/admin/role-icons', req.query as Record<string, unknown>);
  res.render('backend/role_icons/index', { icons });
});

router.get('/role-icons/create', (_req, res) => {
  res.render('backend/role_icons/form', { icon: null });
});

router.post('/role-icons', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (name) {
    store.saveRoleIcon(null, {
      name,
      name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
      icon: req.body?.icon ? String(req.body.icon) : 'fas fa-trophy',
      sort_order: Number(req.body?.sort_order ?? 0),
    });
  }
  res.redirect(303, '/admin/role-icons');
});

router.get('/role-icons/:id/edit', (req, res) => {
  const icon = store.roleIconsById.get(Number(req.params.id)) || null;
  if (!icon) {
    res.redirect('/admin/role-icons');
    return;
  }
  res.render('backend/role_icons/form', { icon });
});

router.post('/role-icons/:id', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  if (name) {
    store.saveRoleIcon(Number(req.params.id), {
      name,
      name_bn: req.body?.name_bn ? String(req.body.name_bn) : null,
      icon: req.body?.icon ? String(req.body.icon) : 'fas fa-trophy',
      sort_order: Number(req.body?.sort_order ?? 0),
    });
  }
  res.redirect(303, '/admin/role-icons');
});

router.post('/role-icons/:id/delete', (req, res) => {
  store.deleteRoleIcon(Number(req.params.id));
  res.redirect(303, '/admin/role-icons');
});

router.get('/applications', (req, res) => {
  const filterSearch = String(req.query.search ?? '').trim();
  const filterLimit = parseLimit(req.query.limit, 10);
  const q = filterSearch.toLowerCase();
  const list = [...store.playerApplications]
    .filter((a) => !q || a.name.toLowerCase().includes(q) || a.phone.toLowerCase().includes(q) || String(a.email ?? '').toLowerCase().includes(q))
    .sort((a, b) => b.id - a.id);
  const applications = paginate(list, req.query.page, filterLimit, '/admin/applications', req.query as Record<string, unknown>);
  res.render('backend/applications/index', { applications, filterLimit, filterSearch });
});

router.get('/applications/export', (_req, res) => {
  const lines = [
    ['ID', 'Name', 'Phone', 'Email', 'Role', 'Date'].join(','),
    ...store.playerApplications.map((a) =>
      [a.id, a.name, a.phone, a.email ?? '', a.preferred_role ?? '', a.created_at ?? ''].map(csvEscape).join(','),
    ),
  ];
  res.setHeader('Content-Type', 'text/csv; charset=UTF-8');
  res.setHeader('Content-Disposition', 'attachment; filename="applications.csv"');
  res.send(lines.join('\n'));
});

router.post('/applications/:id/delete', (req, res) => {
  store.deleteApplication(Number(req.params.id));
  setAdminFlash(res, { success: 'Application deleted.' });
  res.redirect(303, '/admin/applications');
});

router.get('/pages/about', (_req, res) => {
  const sections = [
    { key: 'about_who_text', label: t('en', 'site.about.who_we_are'), rows: 6 },
    { key: 'about_believe_text', label: t('en', 'site.about.believe'), rows: 3 },
    { key: 'about_mission_text', label: t('en', 'site.about.mission'), rows: 3 },
    { key: 'about_vision_text', label: t('en', 'site.about.vision'), rows: 3 },
    { key: 'about_home_text', label: t('en', 'site.about.home_ground'), rows: 3 },
  ].map((s) => {
    const shortKey = s.key.replace(/^about_/, '');
    return {
      ...s,
      en: store.getSetting(s.key) ?? t('en', `site.about.${shortKey}`),
      bn: store.getSetting(`${s.key}_bn`) ?? t('bn', `site.about.${shortKey}`),
    };
  });
  res.render('backend/pages/about', {
    sections,
    since: store.getSetting('about_since') ?? '2004',
  });
});

router.post('/pages/about', (req, res) => {
  store.setSetting('about_since', req.body?.about_since ? String(req.body.about_since) : null);
  for (const key of ['about_who_text', 'about_believe_text', 'about_mission_text', 'about_vision_text', 'about_home_text']) {
    if (req.body?.[key] !== undefined) store.setSetting(key, String(req.body[key]));
    if (req.body?.[`${key}_bn`] !== undefined) store.setSetting(`${key}_bn`, String(req.body[`${key}_bn`]));
  }
  setAdminFlash(res, { success: 'About page updated.' });
  res.redirect(303, '/admin/pages/about');
});

router.get('/pages/contact', (_req, res) => {
  res.render('backend/pages/contact', {
    location: store.getSetting('contact_location') ?? 'East Shewrapara, Begum Rokeya Sarani, Mirpur, Dhaka - 1216, Bangladesh',
    locationBn: store.getSetting('contact_location_bn') ?? 'পূর্ব শেওড়াপাড়া, বেগম রোকেয়া সরণি, মিরপুর, ঢাকা - ১২১৬, বাংলাদেশ',
    phone: store.getSetting('contact_phone') ?? '01674297522',
    email: store.getSetting('contact_email') ?? 'info@rcb.com.bd',
    whatsapp: store.getSetting('contact_whatsapp') ?? 'https://wa.link/c1y139',
  });
});

router.post('/pages/contact', (req, res) => {
  for (const key of ['contact_location', 'contact_location_bn', 'contact_phone', 'contact_email', 'contact_whatsapp']) {
    if (req.body?.[key] !== undefined) store.setSetting(key, String(req.body[key]), true);
  }
  if (req.body?.contact_location !== undefined) store.setSetting('site_address', String(req.body.contact_location), true);
  if (req.body?.contact_location_bn !== undefined) store.setSetting('site_address_bn', String(req.body.contact_location_bn), true);
  if (req.body?.contact_phone !== undefined) store.setSetting('site_phone', String(req.body.contact_phone), true);
  if (req.body?.contact_email !== undefined) store.setSetting('site_email', String(req.body.contact_email), true);
  store.saveSeed();
  setAdminFlash(res, { success: 'Contact page updated.' });
  res.redirect(303, '/admin/pages/contact');
});

router.get('/users', (_req, res) => {
  const users = [...store.users]
    .sort((a, b) => a.id - b.id)
    .map((u) => {
      const role = store.getUserRole(u);
      return {
        ...u,
        role: role?.name ?? 'User',
        roleId: u.role_id,
        avatarUrl: store.getUserAvatarUrl(u),
        permissionCount: store.getUserPermissionIds(u.id).length,
      };
    });
  res.render('backend/users/index', { users });
});

router.get('/users/create', (_req, res) => {
  res.render('backend/users/form', {
    user: null,
    roles: [...store.roles].sort((a, b) => a.sort_order - b.sort_order),
    permissions: [...store.permissions].sort((a, b) => a.sort_order - b.sort_order),
    assignedPermissionIds: [],
  });
});

router.post('/users', (req, res) => {
  const name = String(req.body?.name ?? '').trim();
  const email = String(req.body?.email ?? '').trim();
  if (!name || !email) {
    setAdminFlash(res, { error: 'Name and Email are required.' });
    res.redirect(303, '/admin/users/create');
    return;
  }
  const permIds = parseIdArray(req.body?.permissions ?? req.body?.['permissions[]']);
  store.saveUser(null, {
    name,
    email,
    role_id: req.body?.role_id ? Number(req.body.role_id) : 4,
    is_active: req.body?.is_active === '1' || req.body?.is_active === 'on' || req.body?.is_active === undefined,
    avatar: req.body?.avatar ? String(req.body.avatar).trim() || null : null,
    permission_ids: permIds,
  });
  setAdminFlash(res, { success: `User "${name}" created.` });
  res.redirect(303, '/admin/users');
});

router.get('/users/:id/edit', (req, res) => {
  const u = store.usersById.get(Number(req.params.id));
  if (!u) {
    setAdminFlash(res, { error: 'User not found.' });
    res.redirect('/admin/users');
    return;
  }
  res.render('backend/users/form', {
    user: u,
    roles: [...store.roles].sort((a, b) => a.sort_order - b.sort_order),
    permissions: [...store.permissions].sort((a, b) => a.sort_order - b.sort_order),
    assignedPermissionIds: store.getUserPermissionIds(u.id),
  });
});

router.post('/users/:id', (req, res) => {
  const id = Number(req.params.id);
  const existing = store.usersById.get(id);
  if (!existing) {
    setAdminFlash(res, { error: 'User not found.' });
    res.redirect(303, '/admin/users');
    return;
  }
  const name = String(req.body?.name ?? existing.name).trim();
  const email = String(req.body?.email ?? existing.email).trim();
  const permIds = parseIdArray(req.body?.permissions ?? req.body?.['permissions[]']);
  store.saveUser(id, {
    name,
    email,
    role_id: req.body?.role_id ? Number(req.body.role_id) : existing.role_id,
    is_active: req.body?.is_active === '1' || req.body?.is_active === 'on',
    avatar: req.body?.avatar !== undefined ? (String(req.body.avatar).trim() || existing.avatar) : existing.avatar,
    permission_ids: permIds,
  });
  setAdminFlash(res, { success: `User "${name}" updated.` });
  res.redirect(303, '/admin/users');
});

router.post('/users/:id/delete', (req, res) => {
  const ok = store.deleteUser(Number(req.params.id));
  setAdminFlash(res, ok ? { success: 'User deleted.' } : { error: 'Cannot delete primary Super Admin user.' });
  res.redirect(303, '/admin/users');
});

router.get('/roles', (_req, res) => {
  const roles = [...store.roles]
    .sort((a, b) => a.sort_order - b.sort_order)
    .map((r) => ({
      ...r,
      userCount: store.users.filter((u) => u.role_id === r.id).length,
      permissionCount: store.rolePermissions.filter((rp) => rp.role_id === r.id).length,
    }));
  res.render('backend/roles/index', { roles });
});

router.get('/permissions', (_req, res) => {
  const permissions = [...store.permissions].sort((a, b) => a.sort_order - b.sort_order);
  res.render('backend/permissions/index', { permissions });
});

// ========================
// SETTINGS & DATABASE EXPORT
// ========================
router.get('/settings', (_req, res) => {
  const cfg = store.getSiteConfig('en');
  const customSettings = store.getCustomSettings(RESERVED_SITE_SETTING_KEYS);
  res.render('backend/settings/form', {
    settings: cfg,
    hasCustomLogo: Boolean(store.getSetting('site_logo')),
    hasCustomFavicon: Boolean(store.getSetting('site_favicon')),
    customSettings,
  });
});

router.post('/settings', (req, res) => {
  settingsUpload.fields([
    { name: 'logo', maxCount: 1 },
    { name: 'favIcon', maxCount: 1 },
  ])(req, res, (uploadErr) => {
    if (uploadErr) {
      setAdminFlash(res, { error: uploadErr.message || 'Invalid image upload.' });
      res.redirect(303, '/admin/settings');
      return;
    }

    const body = (req.body ?? {}) as Record<string, unknown>;
    const files = (req.files ?? {}) as Record<string, Express.Multer.File[]>;

    const siteName = String(body.site_name ?? '').trim();
    const email = String(body.email ?? '').trim();
    const address = String(body.address ?? '').trim();
    const phone = String(body.phone ?? '').trim();
    const facebook = String(body.facebook ?? '').trim();
    const twitter = String(body.twitter ?? '').trim();
    const youtube = String(body.youtube ?? '').trim();
    const instagram = String(body.instagram ?? '').trim();
    const linkedin = String(body.linkedin ?? '').trim();
    const whatsapp = String(body.whatsapp ?? '').trim();

    if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setAdminFlash(res, { error: 'Please enter a valid email address.' });
      res.redirect(303, '/admin/settings');
      return;
    }

    store.setSetting('site_name', siteName, true);
    store.setSetting('site_email', email, true);
    store.setSetting('contact_email', email, true);
    store.setSetting('site_address', address, true);
    store.setSetting('contact_location', address, true);
    store.setSetting('site_phone', phone, true);
    store.setSetting('contact_phone', phone, true);

    store.setSetting('social_facebook', facebook, true);
    store.setSetting('social_twitter', twitter, true);
    store.setSetting('social_youtube', youtube, true);
    store.setSetting('social_instagram', instagram, true);
    store.setSetting('social_linkedin', linkedin, true);
    store.setSetting('contact_whatsapp', whatsapp, true);

    // Logo upload / delete
    const logoFile = files.logo?.[0];
    if (logoFile) {
      store.setSetting('site_logo', `images/settings/${logoFile.filename}`, true);
    } else if (body.remove_logo === '1') {
      store.deleteSetting('site_logo', true);
    }

    // FavIcon upload / delete
    const favFile = files.favIcon?.[0];
    if (favFile) {
      store.setSetting('site_favicon', `images/settings/${favFile.filename}`, true);
    } else if (body.remove_favIcon === '1') {
      store.deleteSetting('site_favicon', true);
    }

    // Custom key-value settings (Add / Edit / Delete)
    const rawCustomKeys = body['custom_keys[]'] ?? body.custom_keys;
    const rawCustomValues = body['custom_values[]'] ?? body.custom_values;
    const customKeys = Array.isArray(rawCustomKeys)
      ? rawCustomKeys.map((k) => String(k ?? '').trim())
      : rawCustomKeys !== undefined
        ? [String(rawCustomKeys ?? '').trim()]
        : [];
    const customValues = Array.isArray(rawCustomValues)
      ? rawCustomValues.map((v) => String(v ?? ''))
      : rawCustomValues !== undefined
        ? [String(rawCustomValues ?? '')]
        : [];

    // Remove existing non-reserved custom keys so deleted rows are removed
    for (const existingCustom of store.getCustomSettings(RESERVED_SITE_SETTING_KEYS)) {
      store.deleteSetting(existingCustom.key, true);
    }
    for (let i = 0; i < customKeys.length; i += 1) {
      const k = customKeys[i]
        .toLowerCase()
        .replace(/[^a-z0-9_.-]+/g, '_')
        .replace(/^_+|_+$/g, '');
      const v = String(customValues[i] ?? '').trim();
      if (!k || RESERVED_SITE_SETTING_KEYS.has(k)) continue;
      store.setSetting(k, v, true);
    }

    store.saveSeed();
    setAdminFlash(res, { success: 'Site settings updated successfully.' });
    res.redirect(303, '/admin/settings');
  });
});

router.get(['/database-export', '/database/export.sql'], (_req, res) => {
  const sql = buildUpdatedSqlDump();
  writeUpdatedSqlFile();
  res.setHeader('Content-Type', 'application/sql; charset=UTF-8');
  res.setHeader('Content-Disposition', 'attachment; filename="rcb_database_updated.sql"');
  res.send(sql);
});

router.get('/database/export.json', (_req, res) => {
  store.saveSeed();
  const seedFile = path.resolve(process.cwd(), 'data', 'seed.json');
  const content = fs.existsSync(seedFile) ? fs.readFileSync(seedFile, 'utf8') : '{}';
  res.setHeader('Content-Type', 'application/json; charset=UTF-8');
  res.setHeader('Content-Disposition', 'attachment; filename="seed.json"');
  res.send(content);
});

export default router;
