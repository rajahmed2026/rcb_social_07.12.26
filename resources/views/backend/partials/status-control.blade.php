<div class="admin-status-field">
    <input
        type="checkbox"
        name="{{ $statusName }}"
        value="1"
        id="{{ $statusId }}"
        class="admin-status-field-input"
        role="switch"
        aria-checked="{{ $statusActive ? 'true' : 'false' }}"
        @checked($statusActive)
        data-active-label="Active"
        data-inactive-label="Inactive"
    >
    <label for="{{ $statusId }}" class="admin-status-switch {{ $statusActive ? '' : 'is-inactive' }}">
        <span class="admin-status-icon" data-status-icon>
            <i class="fas {{ $statusActive ? 'fa-check' : 'fa-xmark' }}"></i>
        </span>
        <span class="admin-status-label" data-status-label>{{ $statusActive ? 'Active' : 'Inactive' }}</span>
        <span class="admin-status-knob" aria-hidden="true"></span>
    </label>
</div>
