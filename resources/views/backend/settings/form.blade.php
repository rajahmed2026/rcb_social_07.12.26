@extends('backend.layout')

@section('title', __('site.admin.settings'))

@section('content')
<div class="apl-head">
    <h2 class="apl-title"><i class="fas fa-gear apl-title-ico"></i> {{ __('site.admin.settings') }}</h2>
    <nav>
        <ol class="apl-crumb">
            <li><a class="apl-crumb-link" href="{{ route('admin.dashboard') }}">{{ __('site.admin.dashboard') }} /</a></li>
            <li class="apl-crumb-current">{{ __('site.admin.settings') }}</li>
        </ol>
    </nav>
</div>

<div class="apf-card">
    <h3 class="apf-heading"><i class="fas fa-database apf-heading-ico"></i> {{ __('site.admin.database_backup') }}</h3>
    <div class="apf-hint" style="margin:-12px 0 16px;">{{ __('site.admin.database_backup_hint') }} {{ __('site.admin.storage_note') }}</div>
    <div class="apl-tabs-actions">
        <a href="{{ route('admin.database.export', ['format' => 'sql']) }}" class="apl-addbtn">
            <i class="fas fa-download"></i> {{ __('site.admin.download_sql') }}
        </a>
        <a href="{{ route('admin.database.export', ['format' => 'sqlite']) }}" class="apl-exportbtn">
            <i class="fas fa-download"></i> {{ __('site.admin.download_sqlite') }}
        </a>
        <a href="{{ route('admin.database.export', ['format' => 'zip']) }}" class="apl-exportbtn">
            <i class="fas fa-file-archive"></i> Download Full Backup (Database + Files)
        </a>
    </div>

    <hr style="margin:24px 0;border:0;border-top:1px solid #e5e7eb;">
    <h3 class="apf-heading"><i class="fas fa-upload apf-heading-ico"></i> Database Import</h3>
    <form method="POST" action="{{ route('admin.database.import') }}" enctype="multipart/form-data" class="apf-row">
        @csrf
        <div class="apf-group">
            <input type="file" name="database_file" accept=".sql,.sqlite,.db,.zip" required>
            @error('database_file')<div class="apf-hint apf-hint-error">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="apl-addbtn"><i class="fas fa-upload"></i> Import Database</button>
    </form>
</div>
@endsection
