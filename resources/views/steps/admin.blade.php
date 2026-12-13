@extends('installer::layout')
@section('heading', __('installer::installer.admin.heading'))
@section('intro', __('installer::installer.admin.intro'))
@section('body')
    <form method="post" action="{{ route($routeName.'admin.create') }}">
        @csrf
        <label for="name">{{ __('installer::installer.admin.name') }}</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
        @error('name')<div class="err">{{ $message }}</div>@enderror
        <label for="email">{{ __('installer::installer.admin.email') }}</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        @error('email')<div class="err">{{ $message }}</div>@enderror
        <label for="password">{{ __('installer::installer.admin.password') }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        <div class="hint">{{ __('installer::installer.admin.password_hint', ['min' => $minLength]) }}</div>
        @error('password')<div class="err">{{ $message }}</div>@enderror
        <label for="password_confirmation">{{ __('installer::installer.admin.password_confirmation') }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <div class="actions">
            <span></span>
            <button class="btn" type="submit">{{ __('installer::installer.admin.submit') }}</button>
        </div>
    </form>
@endsection
