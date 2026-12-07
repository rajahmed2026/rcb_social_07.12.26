@extends('backend.layout')

@section('title', __('site.admin.applications'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-user-plus apl-title-ico"></i> {{ __('site.admin.applications') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.applications') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.applications.index') }}" class="apl-tab active">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_registrations') }}
        </a>
        <a href="{{ route('be-a-player.create') }}" target="_blank" class="apl-tab">
            <i class="fas fa-external-link-alt"></i> {{ __('site.admin.registration_form') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('admin.applications.export', request()->only(['search', 'role'])) }}" class="apl-exportbtn" id="regExport">
            <i class="fas fa-download"></i> {{ __('site.admin.export_excel') }}
        </a>
    </div>
</div>

<div class="apl-card">
    <div class="apl-filter-row">
        <div class="apl-filters">
            <label for="regLimit" class="apl-label">{{ __('site.admin.show') }}</label>
            <select id="regLimit" class="apl-entries-select">
                @foreach ([10, 25, 50, 100] as $opt)
                    <option value="{{ $opt }}" @selected($filterLimit == $opt)>{{ $opt }}</option>
                @endforeach
            </select>
            <span class="apl-label">{{ __('site.admin.entries') }}</span>
            <span class="apl-divider"></span>
            <select id="regRole" class="apl-filter-select">
                <option value="">{{ __('site.admin.all_roles') }}</option>
                @foreach ($roles as $opt)
                    <option value="{{ $opt }}" @selected($filterRole === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
        <div class="apl-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="regSearch" class="apl-search-input" placeholder="{{ __('site.admin.search_name_phone_email') }}" value="{{ $filterSearch }}">
        </div>
    </div>

    <div class="apl-scroll">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('site.admin.image') }}</th>
                    <th>{{ __('site.admin.name_en') }}</th>
                    <th>{{ __('site.admin.phone') }}</th>
                    <th>{{ __('site.admin.email') }}</th>
                    <th>{{ __('site.admin.playing_role') }}</th>
                    <th>{{ __('site.admin.district') }}</th>
                    <th>{{ __('site.admin.date') }}</th>
                    <th>{{ __('site.admin.action') }}</th>
                </tr>
            </thead>
            <tbody id="regTableBody">
                @if ($applications->count())
                    @foreach ($applications as $application)
                        <tr>
                            <td>{{ $applications->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="apl-avatar-wrap">
                                    @if ($application->photo)
                                        <img src="{{ asset($application->photo) }}" class="apl-avatar" alt="{{ $application->name }}">
                                    @else
                                        <div class="apl-avatar-placeholder"><i class="fas fa-user"></i></div>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="apl-pname">{{ $application->name }}</div>
                                @if ($application->jersey_size)
                                    <div class="apl-psub">{{ $application->jersey_size }}</div>
                                @endif
                            </td>
                            <td class="apl-muted"><a href="tel:{{ $application->phone }}" class="reg-link">{{ $application->phone }}</a></td>
                            <td class="apl-muted"><a href="mailto:{{ $application->email }}" class="reg-link">{{ $application->email }}</a></td>
                            <td><span class="apl-role-badge">{{ $application->preferred_role ?: '—' }}</span></td>
                            <td class="apl-muted">{{ $application->presentDistrict?->name ?: '—' }}</td>
                            <td>
                                <div class="apl-date-text">{{ $application->created_at?->format('d M Y') }}</div>
                                <div class="apl-time-text">{{ $application->created_at?->format('h:i A') }}</div>
                            </td>
                            <td>
                                <div class="apl-acts">
                                    <button type="button" class="apl-act apl-act-view" data-reg-open title="{{ __('site.admin.view') }}">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4-5.4 6-9 6c-3.6 0-6.6-2-9-6c2.4-4 5.4-6 9-6c3.6 0 6.6 2 9 6"/></svg>
                                    </button>
                                    <form method="POST" action="{{ route('admin.applications.destroy', $application) }}" class="apl-act-form" onsubmit="return confirm('{{ __('site.admin.delete_confirm') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="apl-act apl-act-delete" title="{{ __('site.admin.delete') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 7l16 0"/><path d="M10 11l0 6"/><path d="M14 11l0 6"/><path d="M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2 -2l1 -12"/><path d="M9 7v-3a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v3"/></svg>
                                        </button>
                                    </form>
                                </div>
                                <template class="reg-detail">
                                    <div class="reg-detail-head">
                                        <div class="reg-detail-photo">
                                            @if ($application->photo)
                                                <img src="{{ asset($application->photo) }}" alt="{{ $application->name }}">
                                            @else
                                                <i class="fas fa-user"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <h4>{{ $application->name }}</h4>
                                            <p>{{ $application->preferred_role ?: '—' }}@if ($application->jersey_size) • {{ $application->jersey_size }}@endif</p>
                                            <span class="apl-status-badge active">{{ __('site.admin.registered_on') }}: {{ $application->created_at?->format('d M Y, h:i A') }}</span>
                                        </div>
                                    </div>
                                    <div class="reg-detail-grid">
                                        <div class="reg-detail-item"><span>{{ __('site.admin.phone') }}</span><strong>{{ $application->phone ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.email') }}</span><strong>{{ $application->email ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.dob') }}</span><strong>{{ $application->dob?->format('d M Y') ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.age') }}</span><strong>{{ $application->age ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.be_a_player_page.village') }}</span><strong>{{ $application->present_village ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.district') }}</span><strong>{{ $application->presentDistrict?->name ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.thana') }}</span><strong>{{ $application->presentThana?->name ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.post_office') }}</span><strong>{{ $application->present_post_office ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.be_a_player_page.village') }} ({{ __('site.be_a_player_page.permanent_address') }})</span><strong>{{ $application->permanent_village ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.district') }} ({{ __('site.be_a_player_page.permanent_address') }})</span><strong>{{ $application->permanentDistrict?->name ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.thana') }} ({{ __('site.be_a_player_page.permanent_address') }})</span><strong>{{ $application->permanentThana?->name ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.post_office') }} ({{ __('site.be_a_player_page.permanent_address') }})</span><strong>{{ $application->permanent_post_office ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.be_a_player_page.nationality') }}</span><strong>{{ $application->nationality ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.religion') }}</span><strong>{{ $application->religion ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.admin.blood_group') }}</span><strong>{{ $application->blood_group ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.be_a_player_page.height') }}</span><strong>{{ $application->height ?: '—' }}</strong></div>
                                        <div class="reg-detail-item"><span>{{ __('site.be_a_player_page.facebook_id') }}</span><strong>{{ $application->facebook_id ?: '—' }}</strong></div>
                                    </div>
                                    @if ($application->message)
                                        <div class="reg-detail-message">
                                            <span>{{ __('site.be_a_player_page.message') }}</span>
                                            <p>{{ $application->message }}</p>
                                        </div>
                                    @endif
                                </template>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="9" class="apl-empty">
                            <i class="fas fa-user-plus"></i>
                            <p>{{ __('site.admin.no_registrations') }}</p>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="apl-foot">
        <div id="regEntriesInfo">
            <p class="apl-info">
                {{ __('site.admin.showing') }}
                <span>{{ $applications->firstItem() ?: 0 }}</span>
                {{ __('site.admin.to') }}
                <span>{{ $applications->lastItem() ?: 0 }}</span>
                {{ __('site.admin.of') }}
                <span>{{ $applications->total() }}</span>
                {{ __('site.admin.entries') }}
            </p>
        </div>
        <div id="regPaginationNav">
            @include('backend.partials.pagination', ['paginator' => $applications])
        </div>
    </div>
</div>

<div class="reg-modal" id="regModal" aria-hidden="true">
    <div class="reg-modal-backdrop" data-reg-close></div>
    <div class="reg-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="regModalTitle">
        <div class="reg-modal-head">
            <h3 id="regModalTitle"><i class="fas fa-id-card"></i> {{ __('site.admin.registration_details') }}</h3>
            <button type="button" class="reg-modal-x" data-reg-close aria-label="{{ __('site.admin.close') }}">&times;</button>
        </div>
        <div class="reg-modal-body" id="regModalBody"></div>
    </div>
</div>

<script>
adminLiveTable({
    search: 'regSearch',
    triggers: ['regRole', 'regLimit'],
    queryParams: [['search', 'regSearch'], ['role', 'regRole']],
    limit: 'regLimit',
    pairs: [
        ['#regTableBody', '#regTableBody'],
        ['#regPaginationNav', '#regPaginationNav'],
        ['#regEntriesInfo', '#regEntriesInfo']
    ],
    exportBtn: 'regExport',
    exportUrl: '{{ route('admin.applications.export') }}'
});

(function () {
    var modal = document.getElementById('regModal');
    var modalBody = document.getElementById('regModalBody');
    if (!modal || !modalBody) return;

    function openModal(button) {
        var row = button.closest('tr');
        var template = row ? row.querySelector('template.reg-detail') : null;
        modalBody.innerHTML = template ? template.innerHTML : '';
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        modalBody.innerHTML = '';
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-reg-open]');
        if (opener) {
            openModal(opener);
            return;
        }
        if (event.target.closest('[data-reg-close]')) closeModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeModal();
    });
})();
</script>
@endsection
