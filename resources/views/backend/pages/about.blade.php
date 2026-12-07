@extends('backend.layout')

@section('title', __('site.admin.about_page'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-info-circle apl-title-ico"></i> {{ __('site.admin.about_page') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.about_page') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.pages.about.edit') }}" class="apl-tab active">
            <i class="fas fa-pen-to-square"></i> {{ __('site.admin.edit') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('pages.about') }}" target="_blank" class="apl-exportbtn">
            <i class="fas fa-arrow-up-right-from-square"></i> {{ __('site.admin.view_page') }}
        </a>
    </div>
</div>

<form method="POST" action="{{ route('admin.pages.about.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="apf-card">
        <h3 class="apf-heading"><i class="fas fa-circle-info apf-heading-ico"></i> {{ __('site.admin.about_page') }}</h3>
        <div class="apf-hint" style="margin:-12px 0 16px;">{{ __('site.admin.site_settings_note') }} {{ __('site.admin.page_content_hint') }}</div>

        <div class="apf-group about-image-group">
            <label for="aboutImageInput">{{ __('site.admin.about_image') }}</label>
            <div class="about-image-editor">
                <img
                    class="about-image-preview"
                    id="aboutImagePreview"
                    src="{{ asset($aboutImage) }}"
                    alt="{{ __('site.admin.about_image') }}"
                >
                <div class="about-image-controls">
                    <input type="file" id="aboutImageInput" name="about_image" accept="image/jpeg,image/png,image/webp">
                    <div class="apf-hint">{{ __('site.admin.about_image_hint') }}</div>
                    @if ($aboutImage !== 'images/about/about-1760654278-9326.webp')
                        <label class="about-default-image">
                            <input type="checkbox" name="remove_about_image" value="1" {{ old('remove_about_image') ? 'checked' : '' }}>
                            {{ __('site.admin.use_default_image') }}
                        </label>
                    @endif
                    @error('about_image')
                        <div class="apf-hint apf-hint-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        @foreach ($sections as $section)
            <div class="apf-row">
                <div class="apf-group">
                    <label>{{ $section['label'] }} (EN)</label>
                    <textarea name="{{ $section['key'] }}" rows="{{ $section['rows'] }}">{{ old($section['key'], $section['en']) }}</textarea>
                </div>
                <div class="apf-group">
                    <label>{{ $section['label'] }} (BN)</label>
                    <textarea name="{{ $section['key'] }}_bn" rows="{{ $section['rows'] }}">{{ old($section['key'] . '_bn', $section['bn']) }}</textarea>
                </div>
            </div>
        @endforeach

        <div class="apf-row">
            <div class="apf-group">
                <label>{{ __('site.about.since') }}</label>
                <input type="text" name="about_since" value="{{ old('about_since', $since) }}">
            </div>
        </div>

        <div class="about-custom-sections">
            <div class="about-custom-sections-head">
                <div>
                    <h4>{{ __('site.admin.about_custom_sections') }}</h4>
                    <p class="apf-hint">{{ __('site.admin.about_custom_sections_hint') }}</p>
                </div>
                <button type="button" class="apf-add-btn" id="addAboutSection">
                    <i class="fas fa-plus"></i> {{ __('site.admin.add_about_section') }}
                </button>
            </div>

            <div id="aboutSections">
                @foreach (old('about_custom_sections', $customSections) as $index => $section)
                    <article class="about-custom-section" data-about-section>
                        <div class="about-custom-section-head">
                            <strong>{{ __('site.admin.about_section') }} <span data-section-number>{{ $loop->iteration }}</span></strong>
                            <button type="button" class="apf-stat-del" data-remove-about-section aria-label="{{ __('site.admin.delete') }}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <div class="apf-row">
                            <div class="apf-group">
                                <label>{{ __('site.admin.about_section_title') }} (EN)</label>
                                <input type="text" name="about_custom_sections[{{ $index }}][title]" value="{{ $section['title'] ?? '' }}" maxlength="150" required>
                            </div>
                            <div class="apf-group">
                                <label>{{ __('site.admin.about_section_title') }} (BN)</label>
                                <input type="text" name="about_custom_sections[{{ $index }}][title_bn]" value="{{ $section['title_bn'] ?? '' }}" maxlength="150">
                            </div>
                            <div class="apf-group">
                                <label>{{ __('site.admin.about_section_body') }} (EN)</label>
                                <textarea name="about_custom_sections[{{ $index }}][body]" rows="4" maxlength="5000" required>{{ $section['body'] ?? '' }}</textarea>
                            </div>
                            <div class="apf-group">
                                <label>{{ __('site.admin.about_section_body') }} (BN)</label>
                                <textarea name="about_custom_sections[{{ $index }}][body_bn]" rows="4" maxlength="5000">{{ $section['body_bn'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <div class="apf-actions">
            <a href="{{ route('admin.dashboard') }}" class="apf-cancel">
                <i class="fas fa-arrow-left"></i> {{ __('site.admin.cancel') }}
            </a>
            <button type="reset" class="apf-reset">
                <i class="fas fa-undo-alt"></i> {{ __('site.admin.reset') }}
            </button>
            <button type="submit" class="apf-submit">
                <i class="fas fa-save"></i> {{ __('site.admin.save') }}
            </button>
        </div>
    </div>

    <template id="aboutSectionTemplate">
        <article class="about-custom-section" data-about-section>
            <div class="about-custom-section-head">
                <strong>{{ __('site.admin.about_section') }} <span data-section-number></span></strong>
                <button type="button" class="apf-stat-del" data-remove-about-section aria-label="{{ __('site.admin.delete') }}">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
            <div class="apf-row">
                <div class="apf-group">
                    <label>{{ __('site.admin.about_section_title') }} (EN)</label>
                    <input type="text" name="about_custom_sections[__INDEX__][title]" maxlength="150" required>
                </div>
                <div class="apf-group">
                    <label>{{ __('site.admin.about_section_title') }} (BN)</label>
                    <input type="text" name="about_custom_sections[__INDEX__][title_bn]" maxlength="150">
                </div>
                <div class="apf-group">
                    <label>{{ __('site.admin.about_section_body') }} (EN)</label>
                    <textarea name="about_custom_sections[__INDEX__][body]" rows="4" maxlength="5000" required></textarea>
                </div>
                <div class="apf-group">
                    <label>{{ __('site.admin.about_section_body') }} (BN)</label>
                    <textarea name="about_custom_sections[__INDEX__][body_bn]" rows="4" maxlength="5000"></textarea>
                </div>
            </div>
        </article>
    </template>
</form>

<script>
    (function () {
        var imageInput = document.getElementById('aboutImageInput');
        var imagePreview = document.getElementById('aboutImagePreview');
        var sections = document.getElementById('aboutSections');
        var sectionTemplate = document.getElementById('aboutSectionTemplate');
        var nextIndex = sections ? sections.querySelectorAll('[data-about-section]').length : 0;

        if (imageInput && imagePreview) {
            imageInput.addEventListener('change', function () {
                var file = imageInput.files && imageInput.files[0];
                if (!file) return;
                imagePreview.src = URL.createObjectURL(file);
            });
        }

        function refreshSectionNumbers() {
            if (!sections) return;
            sections.querySelectorAll('[data-about-section]').forEach(function (section, index) {
                section.querySelector('[data-section-number]').textContent = String(index + 1);
            });
        }

        document.getElementById('addAboutSection').addEventListener('click', function () {
            var html = sectionTemplate.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
            sections.insertAdjacentHTML('beforeend', html);
            refreshSectionNumbers();
        });

        document.addEventListener('click', function (event) {
            var removeButton = event.target.closest('[data-remove-about-section]');
            if (!removeButton) return;
            removeButton.closest('[data-about-section]').remove();
            refreshSectionNumbers();
        });
    })();
</script>
@endsection
