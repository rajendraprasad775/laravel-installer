@extends('installer::layout')
@section('heading', __('installer::installer.permissions.heading'))
@section('intro', __('installer::installer.permissions.intro'))
@section('body')
    <div class="rows">
        @foreach ($folders as $folder)
            <div class="row"><code>{{ $folder['path'] }}</code><span class="pill {{ $folder['ok'] ? 'ok' : 'bad' }}">{{ $folder['ok'] ? 'OK' : '✕' }}</span></div>
        @endforeach
    </div>
    @unless ($canContinue)<p class="hint">{{ __('installer::installer.permissions.fix') }}</p>@endunless
    @include('installer::steps._nav')
@endsection
