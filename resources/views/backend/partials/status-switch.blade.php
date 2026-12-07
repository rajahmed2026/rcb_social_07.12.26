<form method="POST" action="{{ route('admin.status.toggle', [$statusResource, $statusId]) }}" class="admin-status-form" data-status-toggle>
    @csrf
    <button
        type="submit"
        class="admin-status-switch is-compact {{ $statusActive ? '' : 'is-inactive' }}"
        data-active-label="{{ $statusActiveLabel ?? 'Active' }}"
        data-inactive-label="{{ $statusInactiveLabel ?? 'Inactive' }}"
        aria-pressed="{{ $statusActive ? 'true' : 'false' }}"
        aria-label="{{ $statusActive ? ($statusActiveLabel ?? 'Active') : ($statusInactiveLabel ?? 'Inactive') }}"
        title="{{ $statusActive ? ($statusActiveLabel ?? 'Active') : ($statusInactiveLabel ?? 'Inactive') }}"
    >
        <span class="admin-status-icon"><i class="fas {{ $statusActive ? 'fa-check' : 'fa-xmark' }}"></i></span>
        <span class="admin-status-label">{{ $statusActive ? ($statusActiveLabel ?? 'Active') : ($statusInactiveLabel ?? 'Inactive') }}</span>
        <span class="admin-status-knob" aria-hidden="true"></span>
    </button>
</form>
