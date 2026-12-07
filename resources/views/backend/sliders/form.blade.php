@extends('backend.layout')

@section('title', $slider->exists ? __('site.admin.edit') . ' — ' . $slider->display_title : __('site.admin.add_slider'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-sliders apl-title-ico"></i> {{ $slider->exists ? __('site.admin.edit') : __('site.admin.add_slider') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li><a class="apl-crumb-link" href="{{ route('admin.sliders.index') }}">{{ __('site.admin.slider') }} /</a></li>
            <li class="apl-crumb-current">{{ $slider->exists ? __('site.admin.edit') : __('site.admin.add') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.sliders.index') }}" class="apl-tab {{ $slider->exists ? 'active' : '' }}">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_sliders') }}
        </a>
        <a href="{{ route('admin.sliders.create') }}" class="apl-tab {{ $slider->exists ? '' : 'active' }}">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_slider') }}
        </a>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" class="apf-card"
      action="{{ $slider->exists ? route('admin.sliders.update', $slider) : route('admin.sliders.store') }}">
    @csrf
    @if ($slider->exists)
        @method('PUT')
    @endif

    <h3 class="apf-heading"><i class="fas fa-info-circle apf-heading-ico"></i> {{ __('site.admin.slider_information') }}</h3>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.title') }}</label>
            <input type="text" name="title" value="{{ old('title', $slider->title) }}" placeholder="{{ __('site.admin.title') }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.title_bn') }}</label>
            <input type="text" name="title_bn" value="{{ old('title_bn', $slider->title_bn) }}" placeholder="{{ __('site.admin.title_bn') }}">
        </div>
    </div>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.image') }} @if (! $slider->exists) <span class="apf-required">*</span>@endif</label>
            <div class="apf-upload">
                <div class="apf-upload-btn-wrap">
                    <div class="apf-upload-btn">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>{{ __('site.admin.choose_image') }}</span>
                    </div>
                    <input type="file" name="image" id="sliderImage" accept="image/*" onchange="previewSliderImage(event)" {{ $slider->exists ? '' : 'required' }}>
                </div>
                <div class="apf-preview-wrap">
                    <img id="sliderImagePreview" src="{{ $slider->image ? asset($slider->image) : '' }}" alt="" class="apf-preview apf-preview-wide" @if (! $slider->image) style="display:none" @endif>
                    <div class="apf-preview-empty" id="sliderImageEmpty" @if ($slider->image) style="display:none" @endif>
                        <i class="fas fa-image"></i>
                    </div>
                </div>
            </div>
            <div class="apf-file-name" id="sliderImageName"></div>
            @error('image')
                <div class="apf-hint apf-hint-error">{{ $message }}</div>
            @enderror
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.sort_order') }}</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $slider->sort_order ?? 0) }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.status') }}</label>
            @include('backend.partials.status-control', [
                'statusName' => 'is_active',
                'statusId' => 'sliderStatus',
                'statusActive' => (bool) old('is_active', $slider->is_active ?? true),
            ])
        </div>
    </div>

    <div class="apf-actions">
        <a href="{{ route('admin.sliders.index') }}" class="apf-cancel">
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
function previewSliderImage(event) {
    var file = event.target.files && event.target.files[0];
    if (!file) return;

    var preview = document.getElementById('sliderImagePreview');
    var empty = document.getElementById('sliderImageEmpty');
    var name = document.getElementById('sliderImageName');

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
