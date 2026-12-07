@php
    $battingSide = $match->liveScoreSession?->batting_side;
    $rcbBatting = $battingSide === 'rcb';
    $opponentBatting = $battingSide === 'opponent';
    $rcbHasLiveInnings = $match->hasStartedLiveInningsFor('rcb');
    $opponentHasLiveInnings = $match->hasStartedLiveInningsFor('opponent');
    $tossSummary = $match->tossWinner && $match->toss_elected
        ? __('site.match_info.toss_line', [
            'team' => $match->tossWinner->display_name,
            'opted' => $match->toss_elected === 'bowl' ? __('site.match_info.bowl') : __('site.match_info.bat'),
        ])
        : null;
@endphp

<a class="match-card live-match-card home-live-card"
   href="{{ route('scoreboard.show', $match->scoreboard_route_key) }}"
   @if ($match->liveScoreSession && $match->liveScoreSession->status !== 'setup')
       data-state-url="{{ route('live-score.data', $match->scoreboard_route_key) }}"
   @endif>
    <span class="badge badge-matchno">{{ __('site.match') }} {{ $match->match_number }}</span>
    <span class="badge badge-live">{{ __('site.live_score.live') }}</span>
    <div class="match-date-pill">{{ $match->match_date->translatedFormat('d M Y') }}</div>
    <div class="home-live-teams">
        <div class="home-live-team{{ $rcbBatting ? ' batting' : '' }}" data-live-side="rcb">
            <img loading="lazy" src="{{ $match->rcb_logo_url }}" alt="{{ __('site.rcb_team_name') }}" class="team-logo">
            <span class="home-live-name">{{ __('site.rcb_team_name') }}<small data-live-state="rcb">{{ $rcbBatting ? __('site.live_score.batting') : __('site.live_score.yet_to_bat') }}</small></span>
            <strong><span data-live-score="rcb">{{ $rcbHasLiveInnings ? ($match->rcb_score ?: ($rcbBatting ? '0-0' : '-')) : '-' }}</span><small data-live-overs="rcb">{{ $rcbHasLiveInnings ? '(' . ($match->rcb_overs ?: '0.0') . ' ov)' : '' }}</small></strong>
        </div>
        <div class="home-live-team{{ $opponentBatting ? ' batting' : '' }}" data-live-side="opponent">
            @if ($match->opponent_logo_url)
                <img loading="lazy" src="{{ $match->opponent_logo_url }}" alt="{{ $match->display_opponent_name }}" class="team-logo opponent">
            @else
                <span class="team-logo opponent">{{ mb_strtoupper(mb_substr($match->display_opponent_name, 0, 2)) }}</span>
            @endif
            <span class="home-live-name">{{ $match->display_opponent_name }}<small data-live-state="opponent">{{ $opponentBatting ? __('site.live_score.batting') : __('site.live_score.yet_to_bat') }}</small></span>
            <strong><span data-live-score="opponent">{{ $opponentHasLiveInnings ? ($match->opponent_score ?: ($opponentBatting ? '0-0' : '-')) : '-' }}</span><small data-live-overs="opponent">{{ $opponentHasLiveInnings ? '(' . ($match->opponent_overs ?: '0.0') . ' ov)' : '' }}</small></strong>
        </div>
    </div>
    <span class="match-footer home-live-footer">
        <span class="home-live-footer-text">
            @if ($tossSummary)
                {{ $tossSummary }}
            @elseif ($rcbHasLiveInnings || $opponentHasLiveInnings)
                {{ __('site.live_score.batting_status', ['team' => $opponentBatting ? $match->display_opponent_name : __('site.rcb_team_name')]) }}
            @else
                {{ __('site.live_score.match_about_to_begin') }}
            @endif
        </span>
    </span>
</a>

@once
    @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            var cards = Array.prototype.slice.call(document.querySelectorAll('.live-match-card[data-state-url]'));

            async function refreshCard(card) {
                try {
                    var response = await fetch(card.dataset.stateUrl, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error('Live match refresh failed (' + response.status + ').');
                    var snapshot = await response.json();
                    if (!snapshot.available) return;

                    ['rcb', 'opponent'].forEach(function (side) {
                        var inningsNumber = Object.keys(snapshot.innings_sides || {}).find(function (number) {
                            return snapshot.innings_sides[number] === side;
                        });
                        var innings = inningsNumber ? snapshot.innings && snapshot.innings[inningsNumber] : null;
                        var hasScore = innings && (
                            Number(inningsNumber) < Number(snapshot.innings_number)
                            || side === snapshot.batting_side
                            || innings.legal_balls
                            || innings.runs
                            || innings.wickets
                        );
                        var score = card.querySelector('[data-live-score="' + side + '"]');
                        var overs = card.querySelector('[data-live-overs="' + side + '"]');
                        var state = card.querySelector('[data-live-state="' + side + '"]');
                        var team = card.querySelector('[data-live-side="' + side + '"]');

                        if (score) score.textContent = hasScore ? (innings.runs || 0) + '-' + (innings.wickets || 0) : '-';
                        if (overs) overs.textContent = hasScore ? '(' + (innings.overs || '0.0') + ' ov)' : '';
                        if (state) state.textContent = side === snapshot.batting_side && snapshot.status === 'live'
                            ? @json(__('site.live_score.batting'))
                            : (hasScore ? (Number(inningsNumber) === 1
                                ? @json(__('site.live_score.first_innings'))
                                : @json(__('site.live_score.second_innings'))
                            ) : @json(__('site.live_score.yet_to_bat')));
                        if (team) team.classList.toggle('batting', side === snapshot.batting_side);
                    });
                } catch (error) {
                    console.error('Unable to refresh live match card.', error);
                }
            }

            cards.forEach(function (card) {
                refreshCard(card);
                window.setInterval(function () { refreshCard(card); }, 6000);
            });
        });
        </script>
    @endpush
@endonce
