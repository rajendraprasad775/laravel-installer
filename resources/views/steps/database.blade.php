@extends('installer::layout')
@section('heading', __('installer::installer.database.heading'))
@section('intro', __('installer::installer.database.intro'))
@section('body')
    <form method="post" action="{{ route($routeName.'database.run') }}" onsubmit="var b=this.querySelector('button');b.disabled=true;b.textContent=@js(__('installer::installer.database.running'));">
        @csrf
        <div class="rows">
            <div class="row"><code>php artisan migrate</code></div>
            @foreach ($seeders as $seeder)
                <div class="row"><code>db:seed {{ class_basename($seeder) }}</code></div>
            @endforeach
        </div>
        <div class="actions">
            <a class="link" href="{{ route($routeName.$steps[$currentIndex - 1]) }}">&larr; {{ __('installer::installer.back') }}</a>
            <button class="btn" type="submit">{{ __('installer::installer.database.submit') }}</button>
        </div>
    </form>
@endsection
