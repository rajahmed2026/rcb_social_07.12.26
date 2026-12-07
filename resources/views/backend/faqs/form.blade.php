@extends('backend.layout')

@section('title', $faq->exists ? __('site.admin.edit') . ' — ' . $faq->display_question : __('site.admin.add_faq'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-circle-question apl-title-ico"></i> {{ $faq->exists ? __('site.admin.edit') : __('site.admin.add_faq') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li><a class="apl-crumb-link" href="{{ route('admin.faqs.index') }}">{{ __('site.admin.faq') }} /</a></li>
            <li class="apl-crumb-current">{{ $faq->exists ? __('site.admin.edit') : __('site.admin.add') }}</li>
        </ol>
    </nav>
</div>

<div class="apl-tabs-row">
    <div class="apl-tabs">
        <a href="{{ route('admin.faqs.index') }}" class="apl-tab {{ $faq->exists ? 'active' : '' }}">
            <i class="fas fa-list"></i> {{ __('site.admin.manage_faqs') }}
        </a>
        <a href="{{ route('admin.faqs.create') }}" class="apl-tab {{ $faq->exists ? '' : 'active' }}">
            <i class="fas fa-plus-circle"></i> {{ __('site.admin.add_faq') }}
        </a>
    </div>
</div>

<form method="POST" class="apf-card"
      action="{{ $faq->exists ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}">
    @csrf
    @if ($faq->exists)
        @method('PUT')
    @endif

    <h3 class="apf-heading"><i class="fas fa-info-circle apf-heading-ico"></i> {{ __('site.admin.faq_information') }}</h3>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.question') }} <span class="apf-required">*</span></label>
            <input type="text" name="question" value="{{ old('question', $faq->question) }}" required placeholder="{{ __('site.admin.question') }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.question_bn') }}</label>
            <input type="text" name="question_bn" value="{{ old('question_bn', $faq->question_bn) }}" placeholder="{{ __('site.admin.question_bn') }}">
        </div>
    </div>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.answer') }} <span class="apf-required">*</span></label>
            <textarea name="answer" rows="5" required placeholder="{{ __('site.admin.answer') }}">{{ old('answer', $faq->answer) }}</textarea>
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.answer_bn') }}</label>
            <textarea name="answer_bn" rows="5" placeholder="{{ __('site.admin.answer_bn') }}">{{ old('answer_bn', $faq->answer_bn) }}</textarea>
        </div>
    </div>

    <div class="apf-row">
        <div class="apf-group">
            <label>{{ __('site.admin.sort_order') }}</label>
            <input type="number" name="sort_order" value="{{ old('sort_order', $faq->sort_order ?? 0) }}">
        </div>
        <div class="apf-group">
            <label>{{ __('site.admin.status') }}</label>
            @include('backend.partials.status-control', [
                'statusName' => 'is_active',
                'statusId' => 'faqStatus',
                'statusActive' => (bool) old('is_active', $faq->is_active ?? true),
            ])
        </div>
    </div>

    <div class="apf-actions">
        <a href="{{ route('admin.faqs.index') }}" class="apf-cancel">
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
@endsection
