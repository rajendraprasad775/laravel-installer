@extends('installer::layout')
@section('heading', __('installer::installer.welcome.heading'))
@section('intro', __('installer::installer.welcome.intro', ['app' => $appName]))
@section('body')
    <ul class="need">
        @if (in_array('license', $steps, true))<li>{{ __('installer::installer.welcome.need_code') }}</li>@endif
        <li>{{ __('installer::installer.welcome.need_db') }}</li>
        @if (in_array('admin', $steps, true))<li>{{ __('installer::installer.welcome.need_admin') }}</li>@endif
    </ul>
    <div class="actions">
        <span></span>
        <a class="btn" href="{{ route($routeName.'requirements') }}">{{ __('installer::installer.welcome.start') }} &rarr;</a>
    </div>
@endsection
