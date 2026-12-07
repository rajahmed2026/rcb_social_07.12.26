@extends('backend.layout')

@section('title', __('site.admin.contact_page'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-envelope apl-title-ico"></i> {{ __('site.admin.contact_page') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.contact_page') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.pages.contact.edit') }}" class="apl-tab active">
            <i class="fas fa-pen-to-square"></i> {{ __('site.admin.edit') }}
        </a>
    </div>
    <div class="apl-tabs-actions">
        <a href="{{ route('pages.contact') }}" target="_blank" class="apl-exportbtn">
            <i class="fas fa-arrow-up-right-from-square"></i> {{ __('site.admin.view_page') }}
        </a>
    </div>
</div>

<form method="POST" action="{{ route('admin.pages.contact.update') }}">
    @csrf
    @method('PUT')

    <div class="apf-card">
        <h3 class="apf-heading"><i class="fas fa-location-dot apf-heading-ico"></i> {{ __('site.contact.location') }}</h3>
        <div class="apf-hint" style="margin:-12px 0 16px;">{{ __('site.admin.site_settings_note') }} {{ __('site.admin.page_content_hint') }}</div>

        <div class="apf-row">
            <div class="apf-group">
                <label>{{ __('site.contact.location') }} (EN)</label>
                <textarea name="contact_location" rows="2">{{ old('contact_location', $location) }}</textarea>
            </div>
            <div class="apf-group">
                <label>{{ __('site.contact.location') }} (BN)</label>
                <textarea name="contact_location_bn" rows="2">{{ old('contact_location_bn', $locationBn) }}</textarea>
            </div>
        </div>
    </div>

    <div class="apf-card apf-card-spaced">
        <h3 class="apf-heading"><i class="fas fa-address-book apf-heading-ico"></i> {{ __('site.admin.contact_details') }}</h3>

        <div class="apf-row apf-row-3">
            <div class="apf-group">
                <label>{{ __('site.contact.phone') }}</label>
                <input type="text" name="contact_phone" value="{{ old('contact_phone', $phone) }}">
            </div>
            <div class="apf-group">
                <label>{{ __('site.contact.email') }}</label>
                <input type="email" name="contact_email" value="{{ old('contact_email', $email) }}">
            </div>
            <div class="apf-group">
                <label>{{ __('site.contact.whatsapp') }}</label>
                <input type="url" name="contact_whatsapp" value="{{ old('contact_whatsapp', $whatsapp) }}">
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
</form>
@endsection
