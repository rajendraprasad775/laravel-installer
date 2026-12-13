@extends('installer::layout')
@section('heading', __('installer::installer.license.activate_heading'))
@section('intro', $verified ? __('installer::installer.license.activate_ok') : __('installer::installer.license.activate_intro'))
@section('body')
    @if ($saved['revoked_reason'] && ! $verified)
        <div class="note error">{{ $saved['revoked_reason'] }}</div>
    @endif
    <form method="post" action="{{ route(config('installer.route_name', 'installer.').'activate.save') }}">
        @csrf
        <label for="purchase_code">{{ __('installer::installer.license.field') }}</label>
        <input id="purchase_code" name="purchase_code" value="{{ old('purchase_code') }}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" autocomplete="off" required>
        <div class="hint">{{ __('installer::installer.license.where') }}</div>
        @error('purchase_code')<div class="err">{{ $message }}</div>@enderror
        <div class="actions">
            <a class="link" href="{{ url('/') }}">&larr; {{ __('installer::installer.back') }}</a>
            <button class="btn" type="submit">{{ __('installer::installer.license.submit') }}</button>
        </div>
    </form>
@endsection
