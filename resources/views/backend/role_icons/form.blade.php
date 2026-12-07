@extends('backend.layout')

@section('title', $icon->exists ? __('site.admin.edit') . ' — ' . $icon->name : __('site.admin.add_role_icon'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-icons apl-title-ico"></i> {{ $icon->exists ? __('site.admin.edit') : __('site.admin.add_role_icon') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li><a class="apl-crumb-link" href="{{ route('admin.role_icons.index') }}">{{ __('site.admin.role_icon') }} /</a></li>
            <li class="apl-crumb-current">{{ $icon->exists ? __('site.admin.edit') : __('site.admin.add') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.role_icons.index') }}" class="apl-tab {{ $icon->exists ? 'active' : '' }}">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_role_icons') }}
        </a>
        <a href="{{ route('admin.role_icons.create') }}" class="apl-tab {{ $icon->exists ? '' : 'active' }}">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_role_icon') }}
        </a>
    </div>
</div>

<form method="POST" class="apf-card"
      action="{{ $icon->exists ? route('admin.role_icons.update', $icon) : route('admin.role_icons.store') }}">
    @csrf
    @if ($icon->exists)
        @method('PUT')
    @endif

    <h3 class="apf-heading"><i class="fas fa-info-circle apf-heading-ico"></i> {{ __('site.admin.role_icon_information') }}</h3>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.name') }} <span class="apf-required">*</span></label>
            <input type="text" name="name" value="{{ old('name', $icon->name) }}" required placeholder="{{ __('site.admin.name') }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.name_bn') }}</label>
            <input type="text" name="name_bn" value="{{ old('name_bn', $icon->name_bn) }}" placeholder="{{ __('site.admin.name_bn') }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.icon_class') }} <span class="apf-required">*</span></label>
            <div class="apl-icon-input">
                <span class="apl-icon-preview" id="roleIconPreview">
                    <i class="{{ old('icon', $icon->icon) ?: 'fas fa-trophy' }}"></i>
                </span>
                <input type="text" name="icon" id="roleIconClass" value="{{ old('icon', $icon->icon) }}" placeholder="fas fa-trophy" required oninput="previewRoleIcon(this.value)">
            </div>
            <div class="apf-hint">{{ __('site.admin.icon_class') }} — e.g. <code>fas fa-trophy</code></div>
        </div>
    </div>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.sort_order') }}</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $icon->sort_order ?? 0) }}">
        </div>
    </div>

    <div class="apf-actions">
        <a href="{{ route('admin.role_icons.index') }}" class="apf-cancel">
            <i class="fas fa-arrow-left"></i> {{ __('site.admin.cancel') }}
        </a>
        <button type="reset" class="apf-reset">
            <i class="fas fa-undo-alt"></i> {{ __('site.admin.reset') }}
        </button>
        <button type="submit" class="apf-submit">
            <i class="fas fa-save"></i> {{ __('site.admin.save') }}
        </button>
    </div>
</form>

<script>
function previewRoleIcon(value) {
    var preview = document.getElementById('roleIconPreview');
    if (!preview) return;
    preview.innerHTML = '<i class="' + (value || 'fas fa-trophy') + '"></i>';
}
</script>
@endsection
