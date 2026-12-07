@extends('frontend.layouts.app')

@section('title', __('site.live_score.live_score') . ' - ' . $match->display_match_name)
@section('meta_description', __('site.meta.live_match', ['name' => $match->display_match_name]))

@section('content')
<main class="container live-public-page"
      id="publicLiveScore"
      data-state-url="{{ route('live-score.data', $match->scoreboard_route_key) }}"
      data-rcb-name="{{ $rcbTeam?->display_name ?? __('site.rcb_team_name') }}"
      data-opponent-name="{{ $match->display_opponent_name }}">
    <div class="live-public-heading">
        <div>
            <a class="live-back-link" href="{{ route('scoreboard.show', $match->scoreboard_route_key) }}">&larr; {{ __('site.matches') }}</a>
            <p class="live-public-eyebrow">{{ __('site.live_score.live_score') }}</p>
            <h1>{{ $match->display_match_name }}</h1>
            <p>{{ $match->match_date->translatedFormat('d M Y, h:i A') }} &bull; {{ $match->venue ?: __('site.live_score.venue') }}</p>
        </div>
        <span class="live-public-badge" id="publicLiveBadge"><span></span>{{ __('site.live_score.live') }}</span>
    </div>

    <section class="live-public-hero" aria-live="polite">
        <div class="live-public-hero-top">
            <span id="publicLiveStatus" class="live-public-status"></span>
            <span id="publicInningsLabel"></span>
        </div>
        <div class="live-public-team" id="publicBattingName"></div>
        <div class="live-public-score">
            <strong id="publicRuns">0</strong><span>/</span><strong id="publicWickets">0</strong>
            <small>(<span id="publicOvers">0.0</span> ov)</small>
        </div>
        <div class="live-public-target" id="publicTarget"></div>
        <div class="live-public-rate">
            <div><span>{{ __('site.live_score.run_rate') }}</span><strong id="publicRunRate">0.00</strong></div>
            <div><span>{{ __('site.live_score.extras') }}</span><strong id="publicExtras">0</strong></div>
            <div><span>{{ __('site.live_score.runs_required') }}</span><strong id="publicRunsRequired">—</strong></div>
            <div><span>{{ __('site.live_score.balls_remaining') }}</span><strong id="publicBallsRemaining">—</strong></div>
        </div>
    </section>

    <div class="live-public-grid">
        <section class="live-public-card">
            <div class="live-public-card-head">
                <h2>{{ __('site.live_score.batters') }}</h2>
                <span id="publicDetailsBattingName">{{ __('site.live_score.current_players') }}</span>
            </div>
            <div class="live-innings-tabs" id="publicInningsTabs"></div>
            <div class="live-public-table-wrap">
                <table class="live-public-table">
                    <thead><tr><th>{{ __('site.players') }}</th><th>{{ __('site.runs') }}</th><th>{{ __('site.balls') }}</th><th>4s</th><th>6s</th></tr></thead>
                    <tbody id="publicBatters"></tbody>
                </table>
            </div>
        </section>

        <section class="live-public-card">
            <div class="live-public-card-head">
                <h2>{{ __('site.live_score.bowling_figures') }}</h2>
                <span id="publicBowlingTeam"></span>
            </div>
            <div class="live-public-table-wrap">
                <table class="live-public-table">
                    <thead><tr><th>{{ __('site.players') }}</th><th>{{ __('site.live_score.overs') }}</th><th>{{ __('site.runs') }}</th><th>{{ __('site.live_score.wickets') }}</th></tr></thead>
                    <tbody id="publicBowlers"></tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="live-public-card">
        <div class="live-public-card-head">
            <h2>{{ __('site.live_score.recent_balls') }}</h2>
            <span id="publicFirstInnings"></span>
        </div>
        <div class="live-public-balls" id="publicRecentBalls"></div>
        <div class="live-public-fow-wrap">
            <strong>{{ __('site.live_score.fall_of_wickets') }}</strong>
            <div class="live-public-fow" id="publicFallOfWickets"></div>
        </div>
    </section>

    <section class="live-public-card live-public-note" id="publicLiveNote" hidden>
        <h2>{{ __('site.live_score.match_note') }}</h2>
        <p id="publicNoteText"></p>
    </section>
</main>

<script>
(() => {
    const root = document.getElementById('publicLiveScore');
    const initial = @json($liveState);
    const strings = {
        live: @json(__('site.live_score.live')),
        innings: @json(__('site.live_score.innings')),
        firstInnings: @json(__('site.live_score.first_innings')),
        secondInnings: @json(__('site.live_score.second_innings')),
        target: @json(__('site.live_score.target')),
        noBalls: @json(__('site.live_score.no_deliveries')),
        noWickets: @json(__('site.live_score.no_wickets')),
        completed: @json(__('site.live_score.completed')),
        inningsBreak: @json(__('site.live_score.innings_break')),
    };
    let selectedInnings = initial.innings_number;

    function setText(id, value) {
        const element = document.getElementById(id);
        if (element) element.textContent = value ?? '';
    }

    function appendCell(row, value) {
        const cell = document.createElement('td');
        cell.textContent = value;
        row.appendChild(cell);
    }

    function render(snapshot) {
        if (!snapshot.available) return;
        const currentInnings = snapshot.current_innings || {};
        const innings = snapshot.innings?.[selectedInnings] || currentInnings;
        const currentBattingName = snapshot.batting_side === 'opponent' ? root.dataset.opponentName : root.dataset.rcbName;
        const selectedSide = snapshot.innings_sides?.[selectedInnings];
        const battingName = selectedSide === 'opponent' ? root.dataset.opponentName : root.dataset.rcbName;
        const bowlingName = selectedSide === 'opponent' ? root.dataset.rcbName : root.dataset.opponentName;
        setText('publicLiveStatus', snapshot.status === 'live' ? strings.live : (snapshot.status === 'completed' ? strings.completed : strings.inningsBreak));
        const badge = document.getElementById('publicLiveBadge');
        if (badge) {
            badge.lastChild.textContent = snapshot.status === 'live' ? strings.live : (snapshot.status === 'completed' ? strings.completed : strings.inningsBreak);
            badge.classList.toggle('completed', snapshot.status === 'completed');
        }
        setText('publicInningsLabel', `${strings.innings} ${snapshot.innings_number}`);
        setText('publicBattingName', currentBattingName);
        setText('publicBowlingTeam', bowlingName);
        setText('publicDetailsBattingName', battingName);
        setText('publicRuns', currentInnings.runs ?? 0);
        setText('publicWickets', currentInnings.wickets ?? 0);
        setText('publicOvers', currentInnings.overs ?? '0.0');
        setText('publicRunRate', currentInnings.legal_balls ? ((currentInnings.runs * 6) / currentInnings.legal_balls).toFixed(2) : '0.00');
        setText('publicExtras', currentInnings.extras?.total ?? 0);

        if (snapshot.target) {
            const needed = Math.max(0, snapshot.target - (currentInnings.runs || 0));
            const remaining = Math.max(0, (snapshot.max_overs * 6) - (currentInnings.legal_balls || 0));
            setText('publicTarget', `${strings.target}: ${snapshot.target}`);
            setText('publicRunsRequired', needed);
            setText('publicBallsRemaining', remaining);
        } else {
            setText('publicTarget', '');
            setText('publicRunsRequired', '—');
            setText('publicBallsRemaining', '—');
        }

        const batters = document.getElementById('publicBatters');
        batters.replaceChildren();
        (innings.batters || []).forEach((batter) => {
            const row = document.createElement('tr');
            appendCell(row, snapshot.players?.[batter.id]?.name || '—');
            appendCell(row, `${batter.runs}${batter.out ? '' : '*'}`);
            appendCell(row, batter.balls);
            appendCell(row, batter.fours);
            appendCell(row, batter.sixes);
            batters.appendChild(row);
        });

        const bowlers = document.getElementById('publicBowlers');
        bowlers.replaceChildren();
        (innings.bowlers || []).forEach((bowler) => {
            const row = document.createElement('tr');
            appendCell(row, snapshot.players?.[bowler.id]?.name || '—');
            appendCell(row, `${Math.floor(bowler.legal_balls / 6)}.${bowler.legal_balls % 6}`);
            appendCell(row, bowler.runs);
            appendCell(row, bowler.wickets);
            bowlers.appendChild(row);
        });

        const recent = document.getElementById('publicRecentBalls');
        recent.replaceChildren();
        (innings.recent || []).forEach((delivery) => {
            const chip = document.createElement('span');
            chip.className = 'live-public-ball' + (delivery.wicket ? ' wicket' : '');
            chip.textContent = delivery.label;
            chip.title = delivery.commentary || '';
            recent.appendChild(chip);
        });
        if (!recent.childElementCount) {
            const empty = document.createElement('span');
            empty.className = 'live-empty-text';
            empty.textContent = strings.noBalls;
            recent.appendChild(empty);
        }
        const fow = document.getElementById('publicFallOfWickets');
        fow.replaceChildren();
        (innings.fall_of_wickets || []).forEach((wicket) => {
            const item = document.createElement('span');
            item.textContent = `${wicket.runs}-${wicket.wicket} (${wicket.over}) · ${snapshot.players?.[wicket.player_id]?.name || ''}`;
            fow.appendChild(item);
        });
        if (!fow.childElementCount) {
            const empty = document.createElement('span');
            empty.className = 'live-empty-text';
            empty.textContent = strings.noWickets;
            fow.appendChild(empty);
        }

        const first = snapshot.innings?.[1];
        const firstSide = snapshot.innings_sides?.[1];
        const firstName = firstSide === 'opponent' ? root.dataset.opponentName : root.dataset.rcbName;
        setText('publicFirstInnings', snapshot.innings_number === 2 && first ? `${firstName}: ${first.runs}/${first.wickets} (${first.overs})` : '');

        const tabs = document.getElementById('publicInningsTabs');
        tabs.replaceChildren();
        [1, 2].forEach((number) => {
            const item = snapshot.innings?.[number];
            if (!item || (number === 2 && !snapshot.innings_sides?.[number])) return;
            const side = snapshot.innings_sides[number];
            const name = side === 'opponent' ? root.dataset.opponentName : root.dataset.rcbName;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'live-innings-tab' + (number === selectedInnings ? ' active' : '');
            button.textContent = `${number === 1 ? strings.firstInnings : strings.secondInnings} · ${name} · ${item.runs}/${item.wickets}`;
            button.addEventListener('click', () => {
                selectedInnings = number;
                render(snapshot);
            });
            tabs.appendChild(button);
        });
        const note = document.getElementById('publicLiveNote');
        note.hidden = !snapshot.note;
        setText('publicNoteText', snapshot.note || '');
    }

    render(initial);
    window.setInterval(async () => {
        try {
            const response = await fetch(root.dataset.stateUrl, { headers: { 'Accept': 'application/json' } });
            if (response.ok) render(await response.json());
        } catch (error) {
            console.error('Unable to refresh live score.', error);
        }
    }, 6000);
})();
</script>
@endsection
