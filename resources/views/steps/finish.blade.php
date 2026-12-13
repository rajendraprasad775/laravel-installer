@extends('installer::layout')
@section('heading', __('installer::installer.finish.heading'))
@section('intro', __('installer::installer.finish.intro', ['app' => $appName]))
@section('body')
    <p style="margin-top:0">{{ __('installer::installer.finish.closed') }}</p>
    <div class="actions">
        <span></span>
        <a class="btn" href="{{ $loginUrl }}">{{ __('installer::installer.finish.login') }} &rarr;</a>
    </div>
@endsection
