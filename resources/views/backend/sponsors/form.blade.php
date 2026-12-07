@extends('backend.layout')

@section('title', $sponsor->exists ? __('site.admin.edit') . ' — ' . $sponsor->name : __('site.admin.add_sponsor'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-handshake apl-title-ico"></i> {{ $sponsor->exists ? __('site.admin.edit') : __('site.admin.add_sponsor') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li><a class="apl-crumb-link" href="{{ route('admin.sponsors.index') }}">{{ __('site.admin.sponsors') }} /</a></li>
            <li class="apl-crumb-current">{{ $sponsor->exists ? __('site.admin.edit') : __('site.admin.add') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.sponsors.index') }}" class="apl-tab {{ $sponsor->exists ? 'active' : '' }}">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_sponsors') }}
        </a>
        <a href="{{ route('admin.sponsors.create') }}" class="apl-tab {{ $sponsor->exists ? '' : 'active' }}">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_sponsor') }}
        </a>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" class="apf-card"
      action="{{ $sponsor->exists ? route('admin.sponsors.update', $sponsor) : route('admin.sponsors.store') }}">
    @csrf
    @if ($sponsor->exists)
        @method('PUT')
    @endif

    <h3 class="apf-heading"><i class="fas fa-info-circle apf-heading-ico"></i> {{ __('site.admin.sponsor_information') }}</h3>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.name') }} <span class="apf-required">*</span></label>
            <input type="text" name="name" value="{{ old('name', $sponsor->name) }}" required placeholder="{{ __('site.admin.name') }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.name_bn') }}</label>
            <input type="text" name="name_bn" value="{{ old('name_bn', $sponsor->name_bn) }}" placeholder="{{ __('site.admin.name_bn') }}">
        </div>
    </div>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.logo') }}</label>
            <div class="apf-upload">
                <div class="apf-upload-btn-wrap">
                    <div class="apf-upload-btn">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>{{ __('site.admin.choose_image') }}</span>
                    </div>
                    <input type="file" name="logo" id="sponsorLogo" accept="image/*" onchange="previewSponsorLogo(event)">
                </div>
                <div class="apf-preview-wrap">
                    <img id="sponsorLogoPreview" src="{{ $sponsor->logo ? asset($sponsor->logo) : '' }}" alt="" class="apf-preview apf-preview-wide" @if (! $sponsor->logo) style="display:none" @endif>
                    <div class="apf-preview-empty" id="sponsorLogoEmpty" @if ($sponsor->logo) style="display:none" @endif>
                        <i class="fas fa-image"></i>
                    </div>
                </div>
            </div>
            <div class="apf-file-name" id="sponsorLogoName"></div>
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.website') }}</label>
            <input type="url" name="website" value="{{ old('website', $sponsor->website) }}" placeholder="https://">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.sort_order') }}</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $sponsor->sort_order ?? 0) }}">
        </div>
    </div>

    <div class="apf-actions">
        <a href="{{ route('admin.sponsors.index') }}" class="apf-cancel">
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
function previewSponsorLogo(event) {
    var file = event.target.files && event.target.files[0];
    if (!file) return;

    var preview = document.getElementById('sponsorLogoPreview');
    var empty = document.getElementById('sponsorLogoEmpty');
    var name = document.getElementById('sponsorLogoName');

    var reader = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = '';
        if (empty) empty.style.display = 'none';
    };
    reader.readAsDataURL(file);

    if (name) name.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
}
</script>
@endsection
