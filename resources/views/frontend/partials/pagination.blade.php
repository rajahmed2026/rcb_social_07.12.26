@if ($paginator->hasPages())
    @php
        $paginator->appends(request()->query());
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $from = $paginator->firstItem() ?? 0;
        $to = $paginator->lastItem() ?? 0;
        $total = $paginator->total();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp
    <div class="tp-pagination site-pager" role="navigation" aria-label="{{ __('site.pagination') }}">
        <div class="tp-pg-summary">
            {{ __('site.pagination_showing', ['from' => $from, 'to' => $to, 'total' => $total]) }}
        </div>

        <nav class="tp-pg-controls">
            @if ($current > 1)
                <a href="{{ $paginator->url(1) }}" class="tp-page-btn" aria-label="{{ __('site.first') }}">&laquo;</a>
                <a href="{{ $paginator->previousPageUrl() }}" class="tp-page-btn" rel="prev" aria-label="{{ __('site.prev') }}">&lsaquo;</a>
            @else
                <span class="tp-page-btn is-disabled" aria-hidden="true">&laquo;</span>
                <span class="tp-page-btn is-disabled" aria-hidden="true">&lsaquo;</span>
            @endif

            @if ($start > 1)
                <a href="{{ $paginator->url(1) }}" class="tp-page-btn">1</a>
                @if ($start > 2)
                    <span class="tp-page-dots">&hellip;</span>
                @endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="tp-page-btn active" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="tp-page-btn">{{ $page }}</a>
                @endif
            @endfor

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="tp-page-dots">&hellip;</span>
                @endif
                <a href="{{ $paginator->url($last) }}" class="tp-page-btn">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="tp-page-btn" rel="next" aria-label="{{ __('site.next') }}">&rsaquo;</a>
                <a href="{{ $paginator->url($last) }}" class="tp-page-btn" aria-label="{{ __('site.last') }}">&raquo;</a>
            @else
                <span class="tp-page-btn is-disabled" aria-hidden="true">&rsaquo;</span>
                <span class="tp-page-btn is-disabled" aria-hidden="true">&raquo;</span>
            @endif
        </nav>

        <div class="tp-pg-page-info">
            {{ __('site.pagination_page_of', ['current' => $current, 'last' => $last]) }}
        </div>

        <form class="tp-pg-jump-form" method="GET" action="{{ url()->current() }}">
            @foreach (request()->except($paginator->getPageName()) as $key => $value)
                @if (is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <input
                type="number"
                name="{{ $paginator->getPageName() }}"
                class="tp-pg-jump-input"
                min="1"
                max="{{ $last }}"
                value="{{ $current }}"
                required
                inputmode="numeric"
                aria-label="{{ __('site.pagination_go_to_page') }}"
            >
            <button type="submit" class="tp-pg-jump-btn">{{ __('site.pagination_go') }}</button>
        </form>
    </div>
@endif
