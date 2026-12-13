@extends('installer::layout')
@section('heading', __('installer::installer.environment.heading'))
@section('intro', __('installer::installer.environment.intro'))
@section('body')
    <form method="post" action="{{ route($routeName.'environment.save') }}" id="env-form">
        @csrf
        <label for="app_url">{{ __('installer::installer.environment.app_url') }}</label>
        <input id="app_url" name="app_url" type="url" value="{{ old('app_url', $defaultUrl) }}" required>
        <div class="hint">{{ __('installer::installer.environment.app_url_hint') }}</div>
        @error('app_url')<div class="err">{{ $message }}</div>@enderror

        <label for="db_connection">{{ __('installer::installer.environment.driver') }}</label>
        <select id="db_connection" name="db_connection">
            @foreach ($drivers as $driver)
                <option value="{{ $driver }}" @selected(old('db_connection', $drivers[0]) === $driver)>{{ __('installer::installer.environment.drivers.'.$driver) }}</option>
            @endforeach
        </select>

        <div id="server-fields">
            <div class="grid2">
                <div>
                    <label for="db_host">{{ __('installer::installer.environment.host') }}</label>
                    <input id="db_host" name="db_host" value="{{ old('db_host', '127.0.0.1') }}">
                    @error('db_host')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label for="db_port">{{ __('installer::installer.environment.port') }}</label>
                    <input id="db_port" name="db_port" inputmode="numeric" value="{{ old('db_port', '3306') }}">
                    @error('db_port')<div class="err">{{ $message }}</div>@enderror
                </div>
            </div>
            <label for="db_database">{{ __('installer::installer.environment.database') }}</label>
            <input id="db_database" name="db_database" value="{{ old('db_database') }}">
            @error('db_database')<div class="err">{{ $message }}</div>@enderror
            <label for="db_username">{{ __('installer::installer.environment.username') }}</label>
            <input id="db_username" name="db_username" value="{{ old('db_username') }}" autocomplete="off">
            @error('db_username')<div class="err">{{ $message }}</div>@enderror
            <label for="db_password">{{ __('installer::installer.environment.password') }}</label>
            <input id="db_password" name="db_password" type="password" autocomplete="new-password">
        </div>

        <div class="actions">
            <a class="link" href="{{ route($routeName.$steps[$currentIndex - 1]) }}">&larr; {{ __('installer::installer.back') }}</a>
            <span>
                @if ($canContinue && $next)<a class="link" style="margin-right:1rem" href="{{ route($routeName.$next) }}">{{ __('installer::installer.continue') }} &rarr;</a>@endif
                <button class="btn" type="submit">{{ __('installer::installer.environment.submit') }}</button>
            </span>
        </div>
    </form>
    <script>
        (function () {
            var select = document.getElementById('db_connection');
            var fields = document.getElementById('server-fields');
            var port = document.getElementById('db_port');
            function sync() {
                var v = select.value;
                fields.style.display = v === 'sqlite' ? 'none' : '';
                if (v === 'pgsql' && port.value === '3306') port.value = '5432';
                if ((v === 'mysql' || v === 'mariadb') && port.value === '5432') port.value = '3306';
            }
            select.addEventListener('change', sync); sync();
        })();
    </script>
@endsection
