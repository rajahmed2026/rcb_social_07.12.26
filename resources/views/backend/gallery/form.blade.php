@extends('backend.layout')

@section('title', $photo->exists ? __('site.admin.edit') . ' — ' . $photo->display_title : __('site.admin.add_gallery'))

@section('content')
@php($currentType = old('type', $photo->type ?? 'photo'))

<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-images apl-title-ico"></i> {{ $photo->exists ? __('site.admin.edit') : __('site.admin.add_gallery') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li><a class="apl-crumb-link" href="{{ route('admin.gallery.index') }}">{{ __('site.admin.gallery') }} /</a></li>
            <li class="apl-crumb-current">{{ $photo->exists ? __('site.admin.edit') : __('site.admin.add') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.gallery.index') }}" class="apl-tab {{ $photo->exists ? 'active' : '' }}">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_gallery') }}
        </a>
        <a href="{{ route('admin.gallery.create') }}" class="apl-tab {{ $photo->exists ? '' : 'active' }}">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_gallery') }}
        </a>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" class="apf-card"
      action="{{ $photo->exists ? route('admin.gallery.update', $photo) : route('admin.gallery.store') }}">
    @csrf
    @if ($photo->exists)
        @method('PUT')
    @endif

    <h3 class="apf-heading"><i class="fas fa-info-circle apf-heading-ico"></i> {{ __('site.admin.gallery_information') }}</h3>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.type') }}</label>
            <select name="type" id="galleryType" onchange="toggleGalleryType()">
                <option value="photo" @selected($currentType === 'photo')>{{ __('site.admin.photo') }}</option>
                <option value="video" @selected($currentType === 'video')>{{ __('site.admin.video') }}</option>
            </select>
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.date') }}</label>
            <input type="date" name="date" value="{{ old('date', $photo->date?->format('Y-m-d')) }}">
        </div>
    </div>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.title') }}</label>
            <input type="text" name="title" value="{{ old('title', $photo->title) }}" placeholder="{{ __('site.admin.title') }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.title_bn') }}</label>
            <input type="text" name="title_bn" value="{{ old('title_bn', $photo->title_bn) }}" placeholder="{{ __('site.admin.title_bn') }}">
        </div>
    </div>

    <div class="apf-row gallery-video-fields">
        <div class="apf-group">
            <label>{{ __('site.admin.video_url') }}</label>
            <input type="text" name="video_code" value="{{ old('video_code', $photo->video_code) }}" placeholder="https://www.youtube.com/watch?v=...">
            @error('video_code')
                <div class="apf-hint apf-hint-error">{{ $message }}</div>
            @enderror
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.thumbnail') }}</label>
            <div class="apf-upload">
                <div class="apf-upload-btn-wrap">
                    <div class="apf-upload-btn">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>{{ __('site.admin.choose_image') }}</span>
                    </div>
                    <input type="file" name="thumbnail" accept="image/*">
                </div>
                <div class="apf-preview-wrap">
                    @if ($photo->thumbnail_url)
                        <img src="{{ $photo->thumbnail_url }}" alt="" class="apf-preview apf-preview-wide">
                    @else
                        <div class="apf-preview-empty"><i class="fas fa-image"></i></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="apf-row gallery-photo-fields">
        <div class="apf-group">
            <label>{{ __('site.admin.image') }} @if (! $photo->exists) <span class="apf-required">*</span>@endif</label>
            <div class="apf-upload">
                <div class="apf-upload-btn-wrap">
                    <div class="apf-upload-btn">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <span>{{ __('site.admin.choose_image') }}</span>
                    </div>
                    <input type="file" name="image" id="galleryImage" accept="image/*" onchange="previewGalleryImage(event)" {{ $photo->exists ? '' : 'required' }}>
                </div>
                <div class="apf-preview-wrap">
                    <img id="galleryImagePreview" src="{{ $photo->image ? asset($photo->image) : '' }}" alt="" class="apf-preview apf-preview-wide" @if (! $photo->image) style="display:none" @endif>
                    <div class="apf-preview-empty" id="galleryImageEmpty" @if ($photo->image) style="display:none" @endif>
                        <i class="fas fa-image"></i>
                    </div>
                </div>
            </div>
            <div class="apf-file-name" id="galleryImageName"></div>
            @error('image')
                <div class="apf-hint apf-hint-error">{{ $message }}</div>
            @enderror
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.sort_order') }}</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $photo->sort_order ?? 0) }}">
        </div>
    </div>

    <div class="apf-actions">
        <a href="{{ route('admin.gallery.index') }}" class="apf-cancel">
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
function toggleGalleryType() {
    var type = document.getElementById('galleryType').value;
    document.querySelectorAll('.gallery-video-fields').forEach(function (el) { el.style.display = type === 'video' ? '' : 'none'; });
    document.querySelectorAll('.gallery-photo-fields').forEach(function (el) { el.style.display = type === 'photo' ? '' : 'none'; });
}

function previewGalleryImage(event) {
    var file = event.target.files && event.target.files[0];
    if (!file) return;

    var preview = document.getElementById('galleryImagePreview');
    var empty = document.getElementById('galleryImageEmpty');
    var name = document.getElementById('galleryImageName');

    var reader = new FileReader();
    reader.onload = function (e) {
        preview.src = e.target.result;
        preview.style.display = '';
        if (empty) empty.style.display = 'none';
    };
    reader.readAsDataURL(file);

    if (name) name.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
}

document.addEventListener('DOMContentLoaded', toggleGalleryType);
</script>
@endsection
