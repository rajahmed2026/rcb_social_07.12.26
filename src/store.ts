import fs from 'node:fs';
import path from 'node:path';
import type {
  FaqRow,
  GalleryPhotoRow,
  LiveScoreDeliveryRow,
  LiveScoreSessionRow,
  LocationRow,
  MatchCommentaryRow,
  MatchExtraRow,
  MatchFallOfWicketRow,
  MatchPlayerStatRow,
  MatchRow,
  MatchSquadRow,
  NewsPostRow,
  PermissionRow,
  PlayerApplicationRow,
  PlayerRow,
  RoleIconRow,
  RolePermissionRow,
  RoleRow,
  SeedData,
  SiteSettingRow,
  SliderRow,
  SponsorRow,
  TeamRow,
  TournamentRow,
  TournamentTeamRow,
  UserPermissionRow,
  UserRow,
} from './types.js';
import { formatDate, t, type Locale } from './i18n.js';
import { formatTeamDisplayName, slugify } from './utils.js';

const seedPath = path.resolve(process.cwd(), 'data', 'seed.json');
const rawSeed: SeedData = JSON.parse(fs.readFileSync(seedPath, 'utf8')) as SeedData;

function normalizeBool(v: number | boolean | null | undefined): boolean {
  return v === true || v === 1;
}

function normalizeAssetPath(p: string | null | undefined): string | null {
  if (!p) return null;
  if (/^https?:\/\//i.test(p) || p.startsWith('/')) return p;
  return `/${p}`;
}

export class MemoryStore {
  readonly teams: TeamRow[] = rawSeed.teams ?? [];
  readonly tournaments: TournamentRow[] = rawSeed.tournaments ?? [];
  tournamentTeams: TournamentTeamRow[] = rawSeed.tournament_teams ?? [];
  readonly roleIcons: RoleIconRow[] = rawSeed.role_icons ?? [];
  readonly locations: LocationRow[] = rawSeed.locations ?? [];
  readonly players: PlayerRow[] = rawSeed.players ?? [];
  readonly matches: MatchRow[] = rawSeed.matches ?? [];
  matchSquads: MatchSquadRow[] = rawSeed.match_squad ?? [];
  readonly matchStats: MatchPlayerStatRow[] = rawSeed.match_player_stats ?? [];
  readonly matchExtras: MatchExtraRow[] = rawSeed.match_extras ?? [];
  readonly matchFow: MatchFallOfWicketRow[] = rawSeed.match_fall_of_wickets ?? [];
  readonly matchCommentaries: MatchCommentaryRow[] = rawSeed.match_commentaries ?? [];
  readonly liveSessions: LiveScoreSessionRow[] = rawSeed.live_score_sessions ?? [];
  readonly liveDeliveries: LiveScoreDeliveryRow[] = rawSeed.live_score_deliveries ?? [];
  readonly newsPosts: NewsPostRow[] = rawSeed.news_posts ?? [];
  readonly galleryPhotos: GalleryPhotoRow[] = rawSeed.gallery_photos ?? [];
  readonly sliders: SliderRow[] = rawSeed.sliders ?? [];
  readonly sponsors: SponsorRow[] = rawSeed.sponsors ?? [];
  readonly siteSettings: SiteSettingRow[] = rawSeed.site_settings ?? [];
  readonly playerApplications: PlayerApplicationRow[] = rawSeed.player_applications ?? [];
  readonly faqs: FaqRow[] = rawSeed.faqs ?? [];
  readonly users: UserRow[] = rawSeed.users ?? [];
  readonly roles: RoleRow[] = rawSeed.roles ?? [];
  readonly permissions: PermissionRow[] = rawSeed.permissions ?? [];
  rolePermissions: RolePermissionRow[] = rawSeed.role_permission ?? [];
  userPermissions: UserPermissionRow[] = rawSeed.user_permission ?? [];

  readonly teamsById = new Map<number, TeamRow>();
  readonly teamsBySlug = new Map<string, TeamRow>();
  readonly tournamentsById = new Map<number, TournamentRow>();
  readonly teamsByTournament = new Map<number, TeamRow[]>();
  readonly roleIconsById = new Map<number, RoleIconRow>();
  readonly locationsById = new Map<number, LocationRow>();
  readonly playersById = new Map<number, PlayerRow>();
  readonly matchesById = new Map<number, MatchRow>();
  readonly matchesByNumber = new Map<number, MatchRow>();
  readonly newsBySlug = new Map<string, NewsPostRow>();
  readonly settingsMap = new Map<string, string>();
  readonly usersById = new Map<number, UserRow>();
  readonly rolesById = new Map<number, RoleRow>();
  readonly permissionsById = new Map<number, PermissionRow>();

  readonly squadByMatch = new Map<number, MatchSquadRow[]>();
  readonly statsByMatch = new Map<number, MatchPlayerStatRow[]>();
  readonly extrasByMatch = new Map<number, MatchExtraRow[]>();
  readonly fowByMatch = new Map<number, MatchFallOfWicketRow[]>();
  readonly commentaryByMatch = new Map<number, MatchCommentaryRow[]>();
  readonly liveSessionByMatch = new Map<number, LiveScoreSessionRow>();
  readonly liveDeliveriesByMatch = new Map<number, LiveScoreDeliveryRow[]>();
  readonly matchIdsWithPlayer = new Map<number, Set<number>>();

  rcbTeam: TeamRow | undefined;

  constructor() {
    this.rebuildIndexes();
  }

  rebuildIndexes(): void {
    this.teamsById.clear();
    this.teamsBySlug.clear();
    this.tournamentsById.clear();
    this.teamsByTournament.clear();
    this.roleIconsById.clear();
    this.locationsById.clear();
    this.playersById.clear();
    this.matchesById.clear();
    this.matchesByNumber.clear();
    this.newsBySlug.clear();
    this.settingsMap.clear();
    this.usersById.clear();
    this.rolesById.clear();
    this.permissionsById.clear();
    this.squadByMatch.clear();
    this.statsByMatch.clear();
    this.extrasByMatch.clear();
    this.fowByMatch.clear();
    this.commentaryByMatch.clear();
    this.liveSessionByMatch.clear();
    this.liveDeliveriesByMatch.clear();
    this.matchIdsWithPlayer.clear();
    this.rcbTeam = undefined;

    for (const item of this.teams) {
      this.teamsById.set(item.id, item);
      if (item.slug) this.teamsBySlug.set(item.slug, item);
      if (normalizeBool(item.is_rcb)) this.rcbTeam = item;
    }
    for (const item of this.tournaments) this.tournamentsById.set(item.id, item);
    for (const link of this.tournamentTeams) {
      const team = this.teamsById.get(link.team_id);
      if (!team) continue;
      const list = this.teamsByTournament.get(link.tournament_id) ?? [];
      if (!list.some((x) => x.id === team.id)) list.push(team);
      this.teamsByTournament.set(link.tournament_id, list);
    }
    for (const item of this.roleIcons) this.roleIconsById.set(item.id, item);
    for (const item of this.locations) this.locationsById.set(item.id, item);
    for (const item of this.players) this.playersById.set(item.id, item);
    for (const item of this.matches) {
      this.matchesById.set(item.id, item);
      if (item.match_number != null) this.matchesByNumber.set(item.match_number, item);
    }
    for (const item of this.newsPosts) {
      if (item.slug) this.newsBySlug.set(item.slug, item);
    }
    for (const s of this.siteSettings) {
      if (s.value !== null && s.value !== '') this.settingsMap.set(s.key, s.value);
    }
    for (const u of this.users) this.usersById.set(u.id, u);
    for (const r of this.roles) this.rolesById.set(r.id, r);
    for (const p of this.permissions) this.permissionsById.set(p.id, p);

    for (const row of this.matchSquads) {
      const list = this.squadByMatch.get(row.match_id) ?? [];
      list.push(row);
      this.squadByMatch.set(row.match_id, list);

      const pSet = this.matchIdsWithPlayer.get(row.player_id) ?? new Set<number>();
      pSet.add(row.match_id);
      this.matchIdsWithPlayer.set(row.player_id, pSet);
    }
    for (const list of this.squadByMatch.values()) {
      list.sort((a, b) => (a.position ?? 999) - (b.position ?? 999) || a.player_id - b.player_id);
    }

    for (const row of this.matchStats) {
      const list = this.statsByMatch.get(row.match_id) ?? [];
      list.push(row);
      this.statsByMatch.set(row.match_id, list);

      for (const pid of [row.player_id, row.fielder_id, row.bowler_id]) {
        if (pid) {
          const pSet = this.matchIdsWithPlayer.get(pid) ?? new Set<number>();
          pSet.add(row.match_id);
          this.matchIdsWithPlayer.set(pid, pSet);
        }
      }
    }
    for (const list of this.statsByMatch.values()) {
      list.sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
    }

    for (const row of this.matchExtras) {
      const list = this.extrasByMatch.get(row.match_id) ?? [];
      list.push(row);
      this.extrasByMatch.set(row.match_id, list);
    }

    for (const row of this.matchFow) {
      const list = this.fowByMatch.get(row.match_id) ?? [];
      list.push(row);
      this.fowByMatch.set(row.match_id, list);
    }
    for (const list of this.fowByMatch.values()) {
      list.sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
    }

    for (const row of this.matchCommentaries) {
      const list = this.commentaryByMatch.get(row.match_id) ?? [];
      list.push(row);
      this.commentaryByMatch.set(row.match_id, list);
    }
    for (const list of this.commentaryByMatch.values()) {
      list.sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
    }

    for (const sess of this.liveSessions) {
      this.liveSessionByMatch.set(sess.match_id, sess);
    }

    for (const d of this.liveDeliveries) {
      const list = this.liveDeliveriesByMatch.get(d.match_id) ?? [];
      list.push(d);
      this.liveDeliveriesByMatch.set(d.match_id, list);
    }
    for (const list of this.liveDeliveriesByMatch.values()) {
      list.sort((a, b) => a.innings_number - b.innings_number || a.sequence - b.sequence);
    }
  }

  saveSeed(): void {
    const payload: SeedData = {
      ...rawSeed,
      teams: this.teams,
      tournaments: this.tournaments,
      tournament_teams: this.tournamentTeams,
      role_icons: this.roleIcons,
      locations: this.locations,
      players: this.players,
      matches: this.matches,
      match_squad: this.matchSquads,
      match_player_stats: this.matchStats,
      match_extras: this.matchExtras,
      match_fall_of_wickets: this.matchFow,
      match_commentaries: this.matchCommentaries,
      live_score_sessions: this.liveSessions,
      live_score_deliveries: this.liveDeliveries,
      news_posts: this.newsPosts,
      gallery_photos: this.galleryPhotos,
      sliders: this.sliders,
      sponsors: this.sponsors,
      site_settings: this.siteSettings,
      player_applications: this.playerApplications,
      faqs: this.faqs,
      users: this.users,
      roles: this.roles,
      permissions: this.permissions,
      role_permission: this.rolePermissions,
      user_permission: this.userPermissions,
    };
    fs.writeFileSync(seedPath, JSON.stringify(payload, null, 2), 'utf8');
  }

  getSetting(key: string, defaultVal: string | null = null): string | null {
    return this.settingsMap.get(key) ?? defaultVal;
  }

  hasSettingKey(key: string): boolean {
    return this.siteSettings.some((s) => s.key === key);
  }

  getRawSetting(key: string): string | null | undefined {
    const row = this.siteSettings.find((s) => s.key === key);
    return row ? row.value : undefined;
  }

  getSiteConfig(locale: Locale = 'en') {
    const pickText = (key: string, fallback: string): string => {
      const val = this.getSetting(key);
      return val && val.trim() !== '' ? val.trim() : fallback;
    };
    const pickOptional = (key: string, defaultUrl: string): string => {
      if (this.hasSettingKey(key)) {
        const raw = this.getRawSetting(key);
        return raw ? raw.trim() : '';
      }
      return defaultUrl;
    };

    const siteName = pickText('site_name', t(locale, 'site.brand'));
    const siteShortName = pickText('site_short_name', 'RCB');
    const email = pickText('site_email', this.getSetting('contact_email') ?? 'info@rcb.com.bd');
    const phone = pickText('site_phone', this.getSetting('contact_phone') ?? '01674297522');
    const defaultAddrEn = 'East Shewrapara, Begum Rokeya Sarani, Mirpur, Dhaka - 1216, Bangladesh';
    const addressEn = pickText('site_address', this.getSetting('contact_location') ?? defaultAddrEn);
    const addressBn = pickText(
      'site_address_bn',
      this.getSetting('contact_location_bn') ??
        'পূর্ব শেওড়াপাড়া, বেগম রোকেয়া সরণি, মিরপুর, ঢাকা - ১২১৬, বাংলাদেশ',
    );
    const address = locale === 'bn' ? addressBn : addressEn;
    const logo = pickText('site_logo', 'images/logo.png');
    const favicon = pickText('site_favicon', 'images/favicon.png');

    return {
      siteName,
      siteShortName,
      email,
      phone,
      address,
      addressEn,
      addressBn,
      logo,
      favicon,
      facebook: pickOptional('social_facebook', 'https://www.facebook.com/realchallengerboys'),
      twitter: pickOptional('social_twitter', 'https://x.com/rcb_2004'),
      youtube: pickOptional('social_youtube', 'https://www.youtube.com/@realchallengerboys'),
      instagram: pickOptional('social_instagram', 'https://www.instagram.com/rcb.com.bd'),
      linkedin: pickOptional('social_linkedin', ''),
      whatsapp: pickOptional('contact_whatsapp', 'https://wa.link/c1y139'),
    };
  }

  getCustomSettings(excludedKeys: Set<string>): SiteSettingRow[] {
    return this.siteSettings
      .filter((s) => !excludedKeys.has(s.key))
      .map((s) => ({ ...s }));
  }

  // ===== Team helpers =====
  getTeamDisplayName(team: TeamRow, locale: Locale): string {
    if (locale === 'bn') {
      if (team.name_bn) return team.name_bn;
      if (normalizeBool(team.is_rcb)) return t(locale, 'site.rcb_team_name');
    }
    return formatTeamDisplayName(team.name);
  }

  getTeamLogoUrl(team: TeamRow | undefined): string | null {
    if (!team) return null;
    if (team.logo) return normalizeAssetPath(team.logo);
    return normalizeBool(team.is_rcb) ? '/images/teams/real-challenger-boys.webp' : null;
  }

  getRcbLogoUrl(): string {
    const logo = this.rcbTeam?.logo;
    return logo ? (normalizeAssetPath(logo) as string) : '/images/teams/real-challenger-boys.webp';
  }

  // ===== Player helpers =====
  getPlayerSlug(player: PlayerRow): string {
    const s = slugify(player.name);
    return s !== '' ? s : String(player.name || player.id);
  }

  resolvePlayer(param: string): PlayerRow | undefined {
    if (/^\d+$/.test(param)) {
      return this.playersById.get(Number(param));
    }
    const lower = param.toLowerCase();
    return this.players.find((p) => this.getPlayerSlug(p).toLowerCase() === lower);
  }

  getPlayerDisplayName(player: PlayerRow, locale: Locale): string {
    return locale === 'bn' && player.name_bn ? player.name_bn : player.name;
  }

  getPlayerDisplayRole(player: PlayerRow, locale: Locale): string {
    if (!player.role) return '';
    const key = `site.roles.${player.role.toLowerCase().replace(/[-\s]+/g, '_')}`;
    const translated = t(locale, key);
    return translated === key ? player.role : translated;
  }

  getPlayerDisplayBio(player: PlayerRow, locale: Locale): string | null {
    return locale === 'bn' && player.bio_bn ? player.bio_bn : player.bio;
  }

  getPlayerPhotoUrl(player: PlayerRow): string {
    return normalizeAssetPath(player.photo) ?? '/images/user_profile.png';
  }

  getPlayerRoleIconPath(player: PlayerRow): string | null {
    if (player.role_icon_id) {
      const icon = this.roleIconsById.get(player.role_icon_id);
      if (icon && /\.(webp|png|jpe?g|gif|svg)$/i.test(icon.icon)) {
        return normalizeAssetPath(icon.icon);
      }
    }
    const map: Record<string, string> = {
      batsman: '/images/role-icons/batsman.webp',
      batting: '/images/role-icons/batsman.webp',
      bowler: '/images/role-icons/bowler.webp',
      bowling: '/images/role-icons/bowler.webp',
      'all-rounder': '/images/role-icons/allrounder.webp',
      allrounder: '/images/role-icons/allrounder.webp',
      alrounder: '/images/role-icons/allrounder.webp',
      wicketkeeper: '/images/role-icons/wicket-keeper.webp',
      'wicket-keeper': '/images/role-icons/wicket-keeper.webp',
      'wicket keeper': '/images/role-icons/wicket-keeper.webp',
    };
    const key = String(player.role ?? '').trim().toLowerCase();
    return map[key] ?? null;
  }

  getPlayerBadge(player: PlayerRow): string {
    if (normalizeBool(player.is_captain)) return 'c';
    if (normalizeBool(player.is_vice_captain)) return 'vc';
    return '';
  }

  getPlayerInitials(player: PlayerRow): string {
    const parts = player.name.trim().split(/\s+/).slice(0, 2);
    const init = parts.map((p) => p.charAt(0).toUpperCase()).join('');
    return init || 'RCB';
  }

  // ===== Match helpers =====
  getMatchOpponentTeam(match: MatchRow): TeamRow | undefined {
    return match.opponent_team_id ? this.teamsById.get(match.opponent_team_id) : undefined;
  }

  getMatchTournament(match: MatchRow): TournamentRow | undefined {
    return match.tournament_id ? this.tournamentsById.get(match.tournament_id) : undefined;
  }

  getMatchTossWinner(match: MatchRow): TeamRow | undefined {
    return match.toss_winner_id ? this.teamsById.get(match.toss_winner_id) : undefined;
  }

  getMatchPlayerOfMatch(match: MatchRow): PlayerRow | undefined {
    return match.player_of_match_id ? this.playersById.get(match.player_of_match_id) : undefined;
  }

  getDisplayOpponentName(match: MatchRow, locale: Locale): string {
    const oppTeam = this.getMatchOpponentTeam(match);
    if (oppTeam) return this.getTeamDisplayName(oppTeam, locale);
    if (locale === 'bn' && match.opponent_name_bn) return match.opponent_name_bn;
    return formatTeamDisplayName(String(match.opponent_name ?? ''));
  }

  getDisplayMatchName(match: MatchRow, locale: Locale): string {
    const oppDisplay = this.getDisplayOpponentName(match, locale);
    let name = match.match_name || `${t(locale, 'site.rcb_team_name')} ${t(locale, 'site.vs')} ${oppDisplay}`;
    if (locale !== 'bn' || !match.match_name) return name;

    name = name.replace(/Real Challenger Boys/gi, t(locale, 'site.rcb_team_name'));
    name = name.replace(/\bRCB\b/gi, 'আরসিবি');
    name = name.replace(/\s+vs\s+/gi, ` ${t(locale, 'site.vs')} `);
    if (match.opponent_name && oppDisplay !== match.opponent_name) {
      const escaped = match.opponent_name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      name = name.replace(new RegExp(escaped, 'gi'), oppDisplay);
    }
    if (match.match_date) {
      const enMonth = formatDate(match.match_date, 'F', 'en');
      const bnMonth = formatDate(match.match_date, 'F', 'bn');
      if (enMonth && bnMonth) {
        name = name.replace(new RegExp(`\\b${enMonth}\\b`, 'gi'), bnMonth);
      }
    }
    return name;
  }

  getFullMatchName(match: MatchRow, locale: Locale = 'en'): string {
    const name = match.match_name || `Match ${match.match_number}: RCB vs ${this.getDisplayOpponentName(match, locale)}`;
    const month = match.match_date ? formatDate(match.match_date, 'F-Y', 'en') : '';
    return `${name}${month ? `; ${month}` : ''}`.replace(/^[;\s]+|[;\s]+$/g, '');
  }

  getScoreboardRouteKey(match: MatchRow): string {
    return `${match.match_number || match.id}-${slugify(this.getFullMatchName(match, 'en'), '-')}`;
  }

  resolveMatch(param: string): MatchRow | undefined {
    const dashIdx = param.indexOf('-');
    const numStr = dashIdx === -1 ? param : param.slice(0, dashIdx);
    const slug = dashIdx === -1 ? '' : param.slice(dashIdx + 1);
    const num = parseInt(numStr, 10) || 0;
    const byNumber = this.matchesByNumber.get(num);
    const byId = this.matchesById.get(num);

    if (slug === '') return byId ?? byNumber;
    if (byNumber && slug === slugify(this.getFullMatchName(byNumber, 'en'), '-')) return byNumber;
    if (byId && slug === slugify(this.getFullMatchName(byId, 'en'), '-')) return byId;
    return byNumber ?? byId;
  }

  getDisplayResultText(match: MatchRow, locale: Locale): string {
    const result = String(match.result_text ?? '').trim();
    if (!result) return '';

    const mWonBy = /\bwon\s+by\s+(\d+)\s+(runs?|wickets?)\b/i.exec(result);
    if (mWonBy && match.won !== null && match.won !== undefined) {
      const winner = normalizeBool(match.won) ? t(locale, 'site.rcb_team_name') : this.getDisplayOpponentName(match, locale);
      const isRun = mWonBy[2].toLowerCase().startsWith('run');
      const key = isRun ? 'site.match_result.won_by_runs' : 'site.match_result.won_by_wickets';
      const countKey = isRun ? 'runs' : 'wickets';
      return t(locale, key, { team: winner, [countKey]: mWonBy[1] });
    }

    if (/\b(?:match\s+)?tied\b/i.test(result)) {
      return t(locale, 'site.match_result.tied');
    }

    if (/\bwon\b/i.test(result) && match.won !== null && match.won !== undefined) {
      const winner = normalizeBool(match.won) ? t(locale, 'site.rcb_team_name') : this.getDisplayOpponentName(match, locale);
      return t(locale, 'site.match_result.won', { team: winner });
    }

    return result;
  }

  getResultLabel(match: MatchRow, locale: Locale): string {
    if (match.status === 'completed') {
      return this.getDisplayResultText(match, locale) || t(locale, 'site.match_result.pending');
    }
    return t(locale, `site.match_status.${match.status}`);
  }

  getOpponentLogoUrl(match: MatchRow): string | null {
    const oppTeam = this.getMatchOpponentTeam(match);
    const teamLogo = this.getTeamLogoUrl(oppTeam);
    if (teamLogo) return teamLogo;
    return normalizeAssetPath(match.opponent_logo);
  }

  hasStartedLiveInningsFor(match: MatchRow, side: 'rcb' | 'opponent'): boolean {
    const session = this.liveSessionByMatch.get(match.id);
    if (!session || !session.first_innings_side) return true;
    if (session.first_innings_side === side) return true;
    const second = session.first_innings_side === 'rcb' ? 'opponent' : 'rcb';
    return session.innings_number >= 2 && side === second;
  }

  // ===== News / Gallery / Slider / Sponsor helpers =====
  getNewsDetails(post: NewsPostRow): Array<{ label: string; value: string }> {
    let raw = post.details;
    if (typeof raw === 'string') {
      try {
        raw = JSON.parse(raw);
      } catch {
        raw = [];
      }
    }
    if (!Array.isArray(raw)) return [];
    return raw
      .filter((r) => String(r?.label ?? '').trim() !== '' && String(r?.value ?? '').trim() !== '')
      .map((r) => ({ label: String(r.label), value: String(r.value) }));
  }

  getGalleryThumbnailUrl(g: GalleryPhotoRow): string {
    return normalizeAssetPath(g.thumbnail) ?? normalizeAssetPath(g.image) ?? '/images/logo.png';
  }

  getFirstBattingSide(match: MatchRow): 'rcb' | 'opponent' {
    if (match.first_team_side === 'opponent' || match.first_team_side === 'rcb') {
      return match.first_team_side;
    }
    const sess = this.liveSessionByMatch.get(match.id);
    if (sess?.first_innings_side === 'opponent' || sess?.first_innings_side === 'rcb') {
      return sess.first_innings_side;
    }
    if (match.toss_winner_id && match.toss_elected) {
      const rcbId = this.rcbTeam?.id ?? 1;
      const rcbWonToss = match.toss_winner_id === rcbId;
      const elected = String(match.toss_elected).toLowerCase();
      if ((rcbWonToss && elected === 'bowl') || (!rcbWonToss && elected === 'bat')) {
        return 'opponent';
      }
    }
    return 'rcb';
  }

  getTournamentTeams(tournamentId: number): TeamRow[] {
    return this.teamsByTournament.get(tournamentId) ?? [];
  }

  createTournament(input: {
    name: string;
    name_bn?: string | null;
    season?: string | null;
    description?: string | null;
    sort_order?: number;
    is_active?: boolean;
  }): TournamentRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    const maxId = this.tournaments.reduce((m, t) => Math.max(m, t.id), 0);
    const baseSlug = slugify(input.name) || `tournament-${maxId + 1}`;
    let uniqueSlug = baseSlug;
    let suffix = 2;
    while (this.tournaments.some((t) => t.slug === uniqueSlug)) {
      uniqueSlug = `${baseSlug}-${suffix++}`;
    }
    const created: TournamentRow = {
      id: maxId + 1,
      name: input.name.trim(),
      name_bn: input.name_bn?.trim() || null,
      slug: uniqueSlug,
      season: input.season?.trim() || null,
      description: input.description?.trim() || null,
      is_active: input.is_active === false ? 0 : 1,
      sort_order: Number.isFinite(input.sort_order) ? Number(input.sort_order) : 0,
      created_at: now,
      updated_at: now,
    };
    this.tournaments.push(created);
    this.rebuildIndexes();
    this.saveSeed();
    return created;
  }

  updateTournament(
    id: number,
    input: {
      name?: string;
      name_bn?: string | null;
      season?: string | null;
      description?: string | null;
      sort_order?: number;
      is_active?: boolean;
    },
  ): TournamentRow | undefined {
    const item = this.tournamentsById.get(id);
    if (!item) return undefined;
    if (input.name !== undefined && input.name.trim() !== '') item.name = input.name.trim();
    if (input.name_bn !== undefined) item.name_bn = input.name_bn?.trim() || null;
    if (input.season !== undefined) item.season = input.season?.trim() || null;
    if (input.description !== undefined) item.description = input.description?.trim() || null;
    if (input.sort_order !== undefined && Number.isFinite(input.sort_order)) item.sort_order = Number(input.sort_order);
    if (input.is_active !== undefined) item.is_active = input.is_active ? 1 : 0;
    item.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
    this.rebuildIndexes();
    this.saveSeed();
    return item;
  }

  syncTournamentTeams(tournamentId: number, teamIds: number[]): void {
    if (!this.tournamentsById.has(tournamentId)) return;
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    this.tournamentTeams = this.tournamentTeams.filter((tt) => tt.tournament_id !== tournamentId);
    let maxId = this.tournamentTeams.reduce((m, tt) => Math.max(m, tt.id), 0);
    const seen = new Set<number>();
    for (const tid of teamIds) {
      if (!tid || seen.has(tid) || !this.teamsById.has(tid)) continue;
      seen.add(tid);
      this.tournamentTeams.push({
        id: ++maxId,
        tournament_id: tournamentId,
        team_id: tid,
        created_at: now,
        updated_at: now,
      });
    }
    this.rebuildIndexes();
    this.saveSeed();
  }

  deleteTournament(id: number): boolean {
    const idx = this.tournaments.findIndex((t) => t.id === id);
    if (idx === -1) return false;
    this.tournaments.splice(idx, 1);
    this.tournamentTeams = this.tournamentTeams.filter((tt) => tt.tournament_id !== id);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  addTournamentTeam(tournamentId: number, teamId: number): boolean {
    if (!this.tournamentsById.has(tournamentId) || !this.teamsById.has(teamId)) return false;
    const exists = this.tournamentTeams.some((tt) => tt.tournament_id === tournamentId && tt.team_id === teamId);
    if (exists) return true;
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    const maxId = this.tournamentTeams.reduce((m, tt) => Math.max(m, tt.id), 0);
    this.tournamentTeams.push({
      id: maxId + 1,
      tournament_id: tournamentId,
      team_id: teamId,
      created_at: now,
      updated_at: now,
    });
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  removeTournamentTeam(tournamentId: number, teamId: number): boolean {
    const before = this.tournamentTeams.length;
    this.tournamentTeams = this.tournamentTeams.filter(
      (tt) => !(tt.tournament_id === tournamentId && tt.team_id === teamId),
    );
    if (this.tournamentTeams.length === before) return false;
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  createMatch(input: {
    team_1_id: number;
    team_2_id: number;
    tournament_id?: number | null;
    match_number?: number | null;
    match_name?: string | null;
    venue?: string | null;
    match_date: string;
    match_time?: string | null;
    format?: string | null;
    status?: string;
    match_info?: string | null;
  }): MatchRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    const maxId = this.matches.reduce((m, x) => Math.max(m, x.id), 0);
    const maxNum = this.matches.reduce((m, x) => Math.max(m, x.match_number ?? 0), 0);
    const rcbId = this.rcbTeam?.id ?? 1;

    const team1 = this.teamsById.get(input.team_1_id);
    const team2 = this.teamsById.get(input.team_2_id);
    const firstIsRcb = input.team_1_id === rcbId || Boolean(team1 && normalizeBool(team1.is_rcb));
    const oppTeam = firstIsRcb ? team2 : team1;
    const first_team_side: 'rcb' | 'opponent' = firstIsRcb ? 'rcb' : 'opponent';

    const dateStr = input.match_time
      ? `${input.match_date} ${input.match_time.length === 5 ? input.match_time + ':00' : input.match_time}`
      : `${input.match_date} 08:00:00`;

    const created: MatchRow = {
      id: maxId + 1,
      match_number: input.match_number ?? maxNum + 1,
      match_name:
        input.match_name?.trim() ||
        `${team1?.name ?? 'Team 1'} vs ${team2?.name ?? 'Team 2'}`,
      match_time: input.match_time?.trim() || '08:00',
      match_info: input.match_info?.trim() || null,
      tournament_id: input.tournament_id || null,
      opponent_team_id: oppTeam?.id ?? null,
      first_team_side,
      opponent_name: oppTeam?.name ?? 'Opponent',
      opponent_name_bn: oppTeam?.name_bn ?? null,
      opponent_short_name: oppTeam?.short_name ?? null,
      opponent_logo: oppTeam?.logo ?? null,
      venue: input.venue?.trim() || null,
      match_date: dateStr,
      status: input.status || 'upcoming',
      format: input.format?.trim() || 'T15',
      rcb_score: null,
      rcb_overs: null,
      rcb_extras: null,
      opponent_score: null,
      opponent_overs: null,
      opponent_extras: null,
      result_text: null,
      won: null,
      toss_winner_id: null,
      toss_elected: null,
      winner_team_id: null,
      player_of_match_id: null,
      created_at: now,
      updated_at: now,
    };

    this.matches.push(created);
    this.rebuildIndexes();
    this.saveSeed();
    return created;
  }

  updateMatch(
    id: number,
    input: {
      team_1_id: number;
      team_2_id: number;
      tournament_id?: number | null;
      match_name?: string | null;
      venue?: string | null;
      match_date: string;
      match_time?: string | null;
      format?: string | null;
      status?: string;
      match_info?: string | null;
    },
  ): MatchRow | undefined {
    const match = this.matchesById.get(id);
    if (!match) return undefined;

    const rcbId = this.rcbTeam?.id ?? 1;
    const team1 = this.teamsById.get(input.team_1_id);
    const team2 = this.teamsById.get(input.team_2_id);
    const firstIsRcb = input.team_1_id === rcbId || Boolean(team1 && normalizeBool(team1.is_rcb));
    const oppTeam = firstIsRcb ? team2 : team1;

    const dateStr = input.match_time
      ? `${input.match_date} ${input.match_time.length === 5 ? input.match_time + ':00' : input.match_time}`
      : `${input.match_date} 08:00:00`;

    match.tournament_id = input.tournament_id || null;
    match.match_name = input.match_name?.trim() || `${team1?.name ?? 'Team 1'} vs ${team2?.name ?? 'Team 2'}`;
    match.match_date = dateStr;
    match.match_time = input.match_time?.trim() || match.match_time || '08:00';
    match.venue = input.venue?.trim() || null;
    match.first_team_side = firstIsRcb ? 'rcb' : 'opponent';
    if (oppTeam) {
      match.opponent_team_id = oppTeam.id;
      match.opponent_name = oppTeam.name;
      match.opponent_name_bn = oppTeam.name_bn ?? null;
      match.opponent_short_name = oppTeam.short_name ?? null;
      match.opponent_logo = oppTeam.logo ?? null;
    }
    if (input.format) match.format = input.format.trim();
    if (input.status) match.status = input.status;
    if (input.match_info !== undefined) match.match_info = input.match_info?.trim() || null;
    match.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');

    this.rebuildIndexes();
    this.saveSeed();
    return match;
  }

  deleteMatch(id: number): boolean {
    const idx = this.matches.findIndex((m) => m.id === id);
    if (idx === -1) return false;
    this.matches.splice(idx, 1);
    this.matchSquads = this.matchSquads.filter((s) => s.match_id !== id);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  deleteMatchSquad(matchId: number): boolean {
    const before = this.matchSquads.length;
    this.matchSquads = this.matchSquads.filter((s) => s.match_id !== matchId);
    if (this.matchSquads.length === before) return false;
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  toggleStatus(resource: string, id: number): { success: boolean; active?: boolean; message: string } {
    if (resource === 'tournaments') {
      const item = this.tournamentsById.get(id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.is_active);
      item.is_active = next ? 1 : 0;
      item.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
      this.rebuildIndexes();
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    if (resource === 'players') {
      const item = this.playersById.get(id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.status);
      item.status = next ? 1 : 0;
      item.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
      this.rebuildIndexes();
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    if (resource === 'player-frontend') {
      const item = this.playersById.get(id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.frontend_show);
      item.frontend_show = next ? 1 : 0;
      item.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
      this.rebuildIndexes();
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    if (resource === 'teams') {
      const item = this.teamsById.get(id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.status);
      item.status = next ? 1 : 0;
      this.rebuildIndexes();
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    if (resource === 'locations') {
      const item = this.locationsById.get(id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.status);
      item.status = next ? 1 : 0;
      this.rebuildIndexes();
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    if (resource === 'sliders') {
      const item = this.sliders.find((s) => s.id === id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.is_active);
      item.is_active = next ? 1 : 0;
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    if (resource === 'users') {
      const item = this.usersById.get(id);
      if (!item) return { success: false, message: 'Not found.' };
      const next = !normalizeBool(item.is_active);
      item.is_active = next ? 1 : 0;
      item.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
      this.rebuildIndexes();
      this.saveSeed();
      return { success: true, active: next, message: 'Saved successfully.' };
    }
    return { success: false, message: 'Unsupported resource.' };
  }

  setSetting(key: string, value: string | null, skipSave = false): void {
    const existing = this.siteSettings.find((s) => s.key === key);
    if (existing) {
      existing.value = value;
    } else {
      const maxId = this.siteSettings.reduce((m, s) => Math.max(m, s.id), 0);
      this.siteSettings.push({ id: maxId + 1, key, value });
    }
    this.rebuildIndexes();
    if (!skipSave) this.saveSeed();
  }

  deleteSetting(key: string, skipSave = false): boolean {
    const idx = this.siteSettings.findIndex((s) => s.key === key);
    if (idx === -1) return false;
    this.siteSettings.splice(idx, 1);
    this.rebuildIndexes();
    if (!skipSave) this.saveSeed();
    return true;
  }

  saveTeam(id: number | null, input: {
    name: string;
    name_bn?: string | null;
    short_name?: string | null;
    short_name_bn?: string | null;
    location?: string | null;
    status?: boolean;
    player_ids?: number[];
  }): TeamRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    let team: TeamRow;
    if (id && this.teamsById.has(id)) {
      team = this.teamsById.get(id)!;
      team.name = input.name.trim();
      team.name_bn = input.name_bn?.trim() || null;
      team.short_name = input.short_name?.trim() || null;
      team.short_name_bn = input.short_name_bn?.trim() || null;
      team.location = input.location?.trim() || null;
      if (input.status !== undefined) team.status = input.status ? 1 : 0;
      team.updated_at = now;
    } else {
      const maxId = this.teams.reduce((m, t) => Math.max(m, t.id), 0);
      const baseSlug = slugify(input.name) || `team-${maxId + 1}`;
      let uniqueSlug = baseSlug;
      let suffix = 2;
      while (this.teams.some((t) => t.slug === uniqueSlug)) uniqueSlug = `${baseSlug}-${suffix++}`;
      team = {
        id: maxId + 1,
        name: input.name.trim(),
        name_bn: input.name_bn?.trim() || null,
        slug: uniqueSlug,
        short_name: input.short_name?.trim() || null,
        short_name_bn: input.short_name_bn?.trim() || null,
        logo: null,
        location: input.location?.trim() || null,
        is_rcb: 0,
        status: input.status === false ? 0 : 1,
        sort_order: 0,
        created_at: now,
        updated_at: now,
      };
      this.teams.push(team);
    }
    if (Array.isArray(input.player_ids)) {
      const pidSet = new Set(input.player_ids.map(Number));
      for (const p of this.players) {
        if (pidSet.has(p.id)) p.team_id = team.id;
      }
    }
    this.rebuildIndexes();
    this.saveSeed();
    return team;
  }

  deleteTeam(id: number): boolean {
    const team = this.teamsById.get(id);
    if (!team || normalizeBool(team.is_rcb)) return false;
    const idx = this.teams.findIndex((t) => t.id === id);
    if (idx === -1) return false;
    this.teams.splice(idx, 1);
    this.tournamentTeams = this.tournamentTeams.filter((tt) => tt.team_id !== id);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  savePlayer(id: number | null, input: Partial<PlayerRow> & { name: string }): PlayerRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    let player: PlayerRow;
    if (id && this.playersById.has(id)) {
      player = this.playersById.get(id)!;
      Object.assign(player, input, { updated_at: now });
    } else {
      const maxId = this.players.reduce((m, p) => Math.max(m, p.id), 0);
      player = {
        id: maxId + 1,
        team_id: input.team_id ?? (this.rcbTeam?.id ?? 1),
        name: input.name.trim(),
        short_name: input.short_name ?? null,
        role: input.role ?? 'Batsman',
        date_of_birth: input.date_of_birth ?? null,
        role_icon_id: input.role_icon_id ?? null,
        district_id: input.district_id ?? null,
        thana_id: input.thana_id ?? null,
        village: input.village ?? null,
        post_office: input.post_office ?? null,
        religion: input.religion ?? null,
        blood_group: input.blood_group ?? null,
        nationality: input.nationality ?? 'Bangladesh',
        debut: input.debut ?? null,
        player_tag: input.player_tag ?? null,
        status: input.status ?? 1,
        frontend_show: input.frontend_show ?? 1,
        jersey_number: input.jersey_number ?? null,
        photo: input.photo ?? null,
        is_captain: input.is_captain ?? 0,
        is_vice_captain: input.is_vice_captain ?? 0,
        matches_played: Number(input.matches_played ?? 0),
        runs: Number(input.runs ?? 0),
        wickets: Number(input.wickets ?? 0),
        batting_style: input.batting_style ?? null,
        bowling_style: input.bowling_style ?? null,
        bio: input.bio ?? null,
        name_bn: input.name_bn ?? null,
        bio_bn: input.bio_bn ?? null,
        created_at: now,
        updated_at: now,
      };
      this.players.push(player);
    }
    this.rebuildIndexes();
    this.saveSeed();
    return player;
  }

  deletePlayer(id: number): boolean {
    const idx = this.players.findIndex((p) => p.id === id);
    if (idx === -1) return false;
    this.players.splice(idx, 1);
    this.matchSquads = this.matchSquads.filter((s) => s.player_id !== id);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  saveNewsPost(id: number | null, input: {
    title: string;
    title_bn?: string | null;
    excerpt?: string | null;
    excerpt_bn?: string | null;
    content?: string | null;
    content_bn?: string | null;
    published_at?: string | null;
    details?: Array<{ label?: string; value?: string }>;
  }): NewsPostRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    let post: NewsPostRow;
    if (id && this.newsPosts.some((n) => n.id === id)) {
      post = this.newsPosts.find((n) => n.id === id)!;
      post.title = input.title.trim();
      post.title_bn = input.title_bn?.trim() || null;
      post.excerpt = input.excerpt?.trim() || null;
      post.excerpt_bn = input.excerpt_bn?.trim() || null;
      post.content = input.content || null;
      post.content_bn = input.content_bn || null;
      if (input.published_at) post.published_at = input.published_at;
      if (input.details) post.details = input.details;
      post.updated_at = now;
    } else {
      const maxId = this.newsPosts.reduce((m, n) => Math.max(m, n.id), 0);
      const baseSlug = slugify(input.title) || `news-${maxId + 1}`;
      let uniqueSlug = baseSlug;
      let suffix = 2;
      while (this.newsPosts.some((n) => n.slug === uniqueSlug)) uniqueSlug = `${baseSlug}-${suffix++}`;
      post = {
        id: maxId + 1,
        title: input.title.trim(),
        title_bn: input.title_bn?.trim() || null,
        slug: uniqueSlug,
        excerpt: input.excerpt?.trim() || null,
        excerpt_bn: input.excerpt_bn?.trim() || null,
        content: input.content || null,
        content_bn: input.content_bn || null,
        image: null,
        published_at: input.published_at || now,
        details: input.details ?? [],
        created_at: now,
        updated_at: now,
      };
      this.newsPosts.push(post);
    }
    this.rebuildIndexes();
    this.saveSeed();
    return post;
  }

  deleteNewsPost(id: number): boolean {
    const idx = this.newsPosts.findIndex((n) => n.id === id);
    if (idx === -1) return false;
    this.newsPosts.splice(idx, 1);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  saveGalleryItem(id: number | null, input: Partial<GalleryPhotoRow>): GalleryPhotoRow {
    let item: GalleryPhotoRow;
    if (id && this.galleryPhotos.some((g) => g.id === id)) {
      item = this.galleryPhotos.find((g) => g.id === id)!;
      Object.assign(item, input);
    } else {
      const maxId = this.galleryPhotos.reduce((m, g) => Math.max(m, g.id), 0);
      item = {
        id: maxId + 1,
        title: input.title ?? null,
        title_bn: input.title_bn ?? null,
        image: input.image ?? null,
        sort_order: Number(input.sort_order ?? 0),
        type: input.type ?? 'photo',
        video_code: input.video_code ?? null,
        thumbnail: input.thumbnail ?? null,
        date: input.date ?? new Date().toISOString().slice(0, 10),
      };
      this.galleryPhotos.push(item);
    }
    this.saveSeed();
    return item;
  }

  deleteGalleryItem(id: number): boolean {
    const idx = this.galleryPhotos.findIndex((g) => g.id === id);
    if (idx === -1) return false;
    this.galleryPhotos.splice(idx, 1);
    this.saveSeed();
    return true;
  }

  saveSponsor(id: number | null, input: Partial<SponsorRow> & { name: string }): SponsorRow {
    let item: SponsorRow;
    if (id && this.sponsors.some((s) => s.id === id)) {
      item = this.sponsors.find((s) => s.id === id)!;
      Object.assign(item, input);
    } else {
      const maxId = this.sponsors.reduce((m, s) => Math.max(m, s.id), 0);
      item = {
        id: maxId + 1,
        name: input.name.trim(),
        name_bn: input.name_bn ?? null,
        logo: input.logo ?? null,
        website: input.website ?? null,
        sort_order: Number(input.sort_order ?? 0),
      };
      this.sponsors.push(item);
    }
    this.saveSeed();
    return item;
  }

  deleteSponsor(id: number): boolean {
    const idx = this.sponsors.findIndex((s) => s.id === id);
    if (idx === -1) return false;
    this.sponsors.splice(idx, 1);
    this.saveSeed();
    return true;
  }

  saveFaq(id: number | null, input: { question: string; answer: string }): FaqRow {
    let item: FaqRow;
    if (id && this.faqs.some((f) => f.id === id)) {
      item = this.faqs.find((f) => f.id === id)!;
      item.question = input.question;
      item.answer = input.answer;
    } else {
      const maxId = this.faqs.reduce((m, f) => Math.max(m, f.id), 0);
      item = { id: maxId + 1, question: input.question, answer: input.answer };
      this.faqs.push(item);
    }
    this.saveSeed();
    return item;
  }

  deleteFaq(id: number): boolean {
    const idx = this.faqs.findIndex((f) => f.id === id);
    if (idx === -1) return false;
    this.faqs.splice(idx, 1);
    this.saveSeed();
    return true;
  }

  saveLocation(id: number | null, input: Partial<LocationRow> & { name: string }): LocationRow {
    let item: LocationRow;
    if (id && this.locationsById.has(id)) {
      item = this.locationsById.get(id)!;
      Object.assign(item, input);
    } else {
      const maxId = this.locations.reduce((m, l) => Math.max(m, l.id), 0);
      item = {
        id: maxId + 1,
        name: input.name.trim(),
        name_bn: input.name_bn ?? null,
        type: input.type ?? 'district',
        parent_id: input.parent_id ?? null,
        sort_order: Number(input.sort_order ?? 0),
        status: input.status ?? 1,
      };
      this.locations.push(item);
    }
    this.rebuildIndexes();
    this.saveSeed();
    return item;
  }

  deleteLocation(id: number): boolean {
    const idx = this.locations.findIndex((l) => l.id === id);
    if (idx === -1) return false;
    this.locations.splice(idx, 1);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  saveSlider(id: number | null, input: Partial<SliderRow>): SliderRow {
    let item: SliderRow;
    if (id && this.sliders.some((s) => s.id === id)) {
      item = this.sliders.find((s) => s.id === id)!;
      Object.assign(item, input);
    } else {
      const maxId = this.sliders.reduce((m, s) => Math.max(m, s.id), 0);
      item = {
        id: maxId + 1,
        title: input.title ?? null,
        title_bn: input.title_bn ?? null,
        image: input.image ?? '/images/logo.png',
        sort_order: Number(input.sort_order ?? 0),
        is_active: input.is_active ?? 1,
      };
      this.sliders.push(item);
    }
    this.saveSeed();
    return item;
  }

  deleteSlider(id: number): boolean {
    const idx = this.sliders.findIndex((s) => s.id === id);
    if (idx === -1) return false;
    this.sliders.splice(idx, 1);
    this.saveSeed();
    return true;
  }

  saveRoleIcon(id: number | null, input: Partial<RoleIconRow> & { name: string }): RoleIconRow {
    let item: RoleIconRow;
    if (id && this.roleIconsById.has(id)) {
      item = this.roleIconsById.get(id)!;
      Object.assign(item, input);
    } else {
      const maxId = this.roleIcons.reduce((m, r) => Math.max(m, r.id), 0);
      item = {
        id: maxId + 1,
        name: input.name.trim(),
        name_bn: input.name_bn ?? null,
        icon: input.icon ?? '/images/role-icons/batsman.webp',
        sort_order: Number(input.sort_order ?? 0),
      };
      this.roleIcons.push(item);
    }
    this.rebuildIndexes();
    this.saveSeed();
    return item;
  }

  deleteRoleIcon(id: number): boolean {
    const idx = this.roleIcons.findIndex((r) => r.id === id);
    if (idx === -1) return false;
    this.roleIcons.splice(idx, 1);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }

  deleteApplication(id: number): boolean {
    const idx = this.playerApplications.findIndex((a) => a.id === id);
    if (idx === -1) return false;
    this.playerApplications.splice(idx, 1);
    this.saveSeed();
    return true;
  }

  getMatchSquadSplit(matchId: number) {
    const match = this.matchesById.get(matchId);
    const rows = this.squadByMatch.get(matchId) ?? [];
    const rcbId = this.rcbTeam?.id ?? 1;
    const oppId = match?.opponent_team_id ?? null;

    const rcb: Array<MatchSquadRow & { player: PlayerRow }> = [];
    const opponent: Array<MatchSquadRow & { player: PlayerRow }> = [];

    for (const row of rows) {
      const player = this.playersById.get(row.player_id);
      if (!player) continue;
      if (oppId && player.team_id === oppId) {
        opponent.push({ ...row, player });
      } else if (player.team_id === rcbId || player.team_id === null) {
        rcb.push({ ...row, player });
      } else {
        opponent.push({ ...row, player });
      }
    }

    rcb.sort((a, b) => (a.position ?? 999) - (b.position ?? 999) || a.id - b.id);
    opponent.sort((a, b) => (a.position ?? 999) - (b.position ?? 999) || a.id - b.id);
    return { rcb, opponent };
  }

  saveMatchSquad(
    matchId: number,
    rcbEntries: Array<{ player_id: number; squad_type: 'playing' | 'extra' }>,
    oppEntries: Array<{ player_id: number; squad_type: 'playing' | 'extra' }>,
  ): void {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    let maxId = this.matchSquads.reduce((m, s) => Math.max(m, s.id), 0);
    this.matchSquads = this.matchSquads.filter((s) => s.match_id !== matchId);

    const appendEntries = (entries: Array<{ player_id: number; squad_type: 'playing' | 'extra' }>) => {
      const seen = new Set<number>();
      let pos = 1;
      for (const e of entries) {
        if (!e.player_id || seen.has(e.player_id) || !this.playersById.has(e.player_id)) continue;
        seen.add(e.player_id);
        this.matchSquads.push({
          id: ++maxId,
          match_id: matchId,
          player_id: e.player_id,
          squad_type: e.squad_type === 'extra' ? 'extra' : 'playing',
          position: pos++,
        });
      }
    };

    appendEntries(rcbEntries);
    appendEntries(oppEntries);

    const match = this.matchesById.get(matchId);
    if (match) match.updated_at = now;

    this.rebuildIndexes();
    this.saveSeed();
  }

  quickAddPlayer(input: { name: string; name_bn?: string | null; team_id: number; role?: string | null }): PlayerRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    const maxId = this.players.reduce((m, p) => Math.max(m, p.id), 0);
    const created: PlayerRow = {
      id: maxId + 1,
      team_id: input.team_id,
      name: input.name.trim(),
      short_name: null,
      role: input.role || 'Batsman',
      date_of_birth: null,
      role_icon_id: null,
      district_id: null,
      thana_id: null,
      village: null,
      post_office: null,
      religion: null,
      blood_group: null,
      nationality: 'Bangladesh',
      debut: null,
      player_tag: null,
      status: 1,
      frontend_show: input.team_id === (this.rcbTeam?.id ?? 1) ? 1 : 0,
      jersey_number: null,
      photo: null,
      is_captain: 0,
      is_vice_captain: 0,
      matches_played: 0,
      runs: 0,
      wickets: 0,
      batting_style: null,
      bowling_style: null,
      bio: null,
      name_bn: input.name_bn?.trim() || null,
      bio_bn: null,
      created_at: now,
      updated_at: now,
    };
    this.players.push(created);
    this.rebuildIndexes();
    this.saveSeed();
    return created;
  }

  toggleMatchBattingOrder(matchId: number): MatchRow | undefined {
    const match = this.matchesById.get(matchId);
    if (!match) return undefined;
    const current = this.getFirstBattingSide(match);
    match.first_team_side = current === 'opponent' ? 'rcb' : 'opponent';
    match.updated_at = new Date().toISOString().slice(0, 19).replace('T', ' ');
    this.rebuildIndexes();
    this.saveSeed();
    return match;
  }

  addPlayerApplication(app: Omit<PlayerApplicationRow, 'id' | 'created_at'>): PlayerApplicationRow {
    const maxId = this.playerApplications.reduce((m, a) => Math.max(m, a.id), 0);
    const created: PlayerApplicationRow = {
      ...app,
      id: maxId + 1,
      created_at: new Date().toISOString(),
    };
    this.playerApplications.push(created);
    this.saveSeed();
    return created;
  }

  getUserRole(user: UserRow): RoleRow | undefined {
    return user.role_id ? this.rolesById.get(user.role_id) : undefined;
  }

  getUserAvatarUrl(user: UserRow): string | null {
    return user.avatar ? normalizeAssetPath(user.avatar) : null;
  }

  getUserPermissionIds(userId: number): number[] {
    const direct = this.userPermissions.filter((up) => up.user_id === userId).map((up) => up.permission_id);
    if (direct.length > 0) return direct;
    const u = this.usersById.get(userId);
    if (!u || !u.role_id) return [];
    return this.rolePermissions.filter((rp) => rp.role_id === u.role_id).map((rp) => rp.permission_id);
  }

  saveUser(id: number | null, data: {
    name: string;
    email: string;
    role_id: number | null;
    is_active: boolean;
    avatar?: string | null;
    permission_ids?: number[];
  }): UserRow {
    const now = new Date().toISOString().slice(0, 19).replace('T', ' ');
    let row: UserRow | undefined;
    if (id) {
      row = this.usersById.get(id);
      if (row) {
        row.name = data.name.trim();
        row.email = data.email.trim();
        row.role_id = data.role_id;
        row.is_active = data.is_active ? 1 : 0;
        if (data.avatar !== undefined) row.avatar = data.avatar;
        row.updated_at = now;
      }
    }
    if (!row) {
      const maxId = this.users.reduce((m, u) => Math.max(m, u.id), 0);
      row = {
        id: maxId + 1,
        name: data.name.trim(),
        email: data.email.trim(),
        password: null,
        role_id: data.role_id,
        manager_id: null,
        is_active: data.is_active ? 1 : 0,
        avatar: data.avatar ?? null,
        created_at: now,
        updated_at: now,
      };
      this.users.push(row);
    }
    if (Array.isArray(data.permission_ids)) {
      let maxUpId = this.userPermissions.reduce((m, up) => Math.max(m, up.id), 0);
      this.userPermissions = this.userPermissions.filter((up) => up.user_id !== row!.id);
      for (const pid of data.permission_ids) {
        if (!this.permissionsById.has(pid)) continue;
        this.userPermissions.push({ id: ++maxUpId, user_id: row.id, permission_id: pid, created_at: now, updated_at: now });
      }
    }
    this.rebuildIndexes();
    this.saveSeed();
    return row;
  }

  deleteUser(id: number): boolean {
    if (id === 1) return false; // Protect primary super admin
    const idx = this.users.findIndex((u) => u.id === id);
    if (idx === -1) return false;
    this.users.splice(idx, 1);
    this.userPermissions = this.userPermissions.filter((up) => up.user_id !== id);
    this.rebuildIndexes();
    this.saveSeed();
    return true;
  }
}

export const store = new MemoryStore();
export { normalizeAssetPath, normalizeBool };
