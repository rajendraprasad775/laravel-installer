@extends('installer::layout')
@section('heading', __('installer::installer.requirements.heading'))
@section('intro', __('installer::installer.requirements.intro'))
@section('body')
    <div class="rows">
        <div class="row">
            <span>{{ __('installer::installer.requirements.php', ['required' => $phpRequired]) }}
                <span class="hint">· {{ __('installer::installer.requirements.yours', ['version' => $phpVersion]) }}</span></span>
            <span class="pill {{ $phpOk ? 'ok' : 'bad' }}">{{ $phpOk ? 'OK' : '✕' }}</span>
        </div>
        @foreach ($extensions as $ext)
            <div class="row"><span>{{ $ext['name'] }}</span><span class="pill {{ $ext['ok'] ? 'ok' : 'bad' }}">{{ $ext['ok'] ? 'OK' : '✕' }}</span></div>
        @endforeach
    </div>
    @unless ($canContinue)<p class="hint">{{ __('installer::installer.requirements.fix') }}</p>@endunless
    @include('installer::steps._nav')
@endsection
