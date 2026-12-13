@extends('installer::layout')
@section('heading', __('installer::installer.license.heading'))
@section('intro', __('installer::installer.license.intro'))
@section('body')
    @if ($devMode)
        <div class="note warning">{{ __('installer::installer.license.dev_mode') }}</div>
    @endif
    @if ($saved['verified'])
        <div class="note success">{{ __('installer::installer.license.already', ['code' => $saved['purchase_code_masked']]) }}</div>
    @endif
    <form method="post" action="{{ route($routeName.'license.verify') }}">
        @csrf
        <label for="purchase_code">{{ __('installer::installer.license.field') }}</label>
        <input id="purchase_code" name="purchase_code" value="{{ old('purchase_code') }}" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" autocomplete="off" spellcheck="false" required>
        <div class="hint">{{ __('installer::installer.license.where') }}</div>
        @error('purchase_code')<div class="err">{{ $message }}</div>@enderror
        <div class="actions">
            <a class="link" href="{{ route($routeName.$steps[$currentIndex - 1]) }}">&larr; {{ __('installer::installer.back') }}</a>
            <span>
                @if ($canContinue && $next)<a class="link" style="margin-right:1rem" href="{{ route($routeName.$next) }}">{{ __('installer::installer.continue') }} &rarr;</a>@endif
                <button class="btn" type="submit">{{ __('installer::installer.license.submit') }}</button>
            </span>
        </div>
    </form>
@endsection
