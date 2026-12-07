@extends('frontend.layouts.app')

@section('title', __('site.teams_page.title'))

@section('content')
    <div class="container">
        <div class="teams-head">
            <span class="teams-headbar"></span>
            <div>
                <h1 class="teams-title">{{ __('site.teams_page.title') }}</h1>
                <p class="teams-sub">{{ __('site.teams_page.subtitle') }}</p>
            </div>
        </div>

        <div class="tcard-grid" id="teamsGrid">
            @foreach ($teams as $team)
                <a href="{{ route('teams.profile', $team['slug']) }}" class="tcard">
                    <div class="tcard-logo-row">
                        <div class="tcard-logo-ring">
                            @if ($team['logo'])
                                <img loading="lazy" src="{{ asset($team['logo']) }}" alt="{{ $team['name'] }}" class="tcard-logo">
                            @else
                                <div class="tcard-logo-fallback">{{ mb_strtoupper(mb_substr($team['name'], 0, 2)) }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="tcard-body">
                        <h3 class="tcard-name">{{ $team['display_name'] }}</h3>
                        @if ($team['short_name'])
                            <p class="tcard-short">{{ $team['short_name'] }}</p>
                        @endif
                        <div class="tcard-divider"></div>
                        <div class="tcard-pills">
                            <span class="tpill tpill-gray">{{ $team['played'] }} {{ __('site.matches') }}</span>
                            <span class="tpill tpill-win">{{ $team['won'] }} {{ __('site.won') }}</span>
                            <span class="tpill tpill-loss">{{ $team['lost'] }} {{ __('site.lost') }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="tp-pagination teams-pager" id="teamsPager"
             data-showing-template="{{ __('site.teams_page.showing_teams') }}"
             data-page-template="{{ __('site.teams_page.page_of') }}" hidden>
            <div class="tp-pg-summary" id="teamsPgSummary"></div>
            <nav class="tp-pg-controls" id="teamsPgControls" aria-label="{{ __('site.pagination') }}"></nav>
            <div class="tp-pg-page-info" id="teamsPgPageInfo"></div>
            <form class="tp-pg-jump-form" id="teamsPgJump">
                <input type="number" class="tp-pg-jump-input" min="1" value="1" required inputmode="numeric" aria-label="{{ __('site.pagination_go_to_page') }}">
                <button type="submit" class="tp-pg-jump-btn">{{ __('site.pagination_go') }}</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var grid = document.getElementById('teamsGrid');
        var pager = document.getElementById('teamsPager');
        if (!grid || !pager) return;

        var cards = Array.prototype.slice.call(grid.querySelectorAll('.tcard'));
        var summary = document.getElementById('teamsPgSummary');
        var controls = document.getElementById('teamsPgControls');
        var pageInfo = document.getElementById('teamsPgPageInfo');
        var jumpForm = document.getElementById('teamsPgJump');
        var jumpInput = jumpForm.querySelector('.tp-pg-jump-input');
        var showingTpl = pager.getAttribute('data-showing-template') || 'Showing :from to :to of :total Teams';
        var pageTpl = pager.getAttribute('data-page-template') || @json(__('site.teams_page.page_of'));
        var perPage = 9;
        var total = cards.length;
        var totalPages = Math.max(1, Math.ceil(total / perPage));
        var current = 1;

        if (total <= perPage) {
            pager.hidden = true;
            return;
        }

        pager.hidden = false;

        function fill(tpl, vars) {
            return tpl.replace(/:([a-z]+)/gi, function (match, key) {
                return Object.prototype.hasOwnProperty.call(vars, key) ? vars[key] : match;
            });
        }

        function pageWindow() {
            var pages = [];
            var start = Math.max(1, current - 2);
            var end = Math.min(totalPages, current + 2);

            if (start > 1) pages.push(1);
            if (start > 2) pages.push('dots');
            for (var p = start; p <= end; p++) pages.push(p);
            if (end < totalPages - 1) pages.push('dots');
            if (end < totalPages) pages.push(totalPages);

            return pages;
        }

        function makeButton(label, page, options) {
            var el = document.createElement('button');
            el.type = 'button';
            el.className = 'tp-page-btn' + (options && options.active ? ' active' : '');
            el.innerHTML = label;

            if (options && options.disabled) {
                el.disabled = true;
            } else {
                el.setAttribute('data-page', page);
            }

            return el;
        }

        function render() {
            cards.forEach(function (card, i) {
                var page = Math.floor(i / perPage) + 1;
                card.style.display = page === current ? '' : 'none';
            });

            var from = (current - 1) * perPage + 1;
            var to = Math.min(current * perPage, total);

            summary.textContent = fill(showingTpl, { from: from, to: to, total: total });
            pageInfo.textContent = fill(pageTpl, { current: current, last: totalPages });
            jumpInput.max = totalPages;
            jumpInput.value = current;

            controls.innerHTML = '';
            controls.appendChild(makeButton('&laquo;', 1, { disabled: current === 1 }));
            controls.appendChild(makeButton('&lsaquo;', current - 1, { disabled: current === 1 }));

            pageWindow().forEach(function (p) {
                if (p === 'dots') {
                    var dots = document.createElement('span');
                    dots.className = 'tp-page-dots';
                    dots.textContent = '\u2026';
                    controls.appendChild(dots);

                    return;
                }

                controls.appendChild(makeButton(String(p), p, { active: p === current }));
            });

            controls.appendChild(makeButton('&rsaquo;', current + 1, { disabled: current === totalPages }));
            controls.appendChild(makeButton('&raquo;', totalPages, { disabled: current === totalPages }));
        }

        controls.addEventListener('click', function (e) {
            var btn = e.target.closest('.tp-page-btn[data-page]');
            if (!btn) return;

            current = parseInt(btn.getAttribute('data-page'), 10);
            render();
            grid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });

        jumpForm.addEventListener('submit', function (e) {
            e.preventDefault();
            current = parseInt(jumpInput.value, 10);
            render();
            grid.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });

        render();
    });
    </script>
@endpush
