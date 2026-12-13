{{-- Back / continue bar for the read-only check steps. --}}
<div class="actions">
    @php($prev = $steps[$currentIndex - 1] ?? null)
    @if ($prev)
        <a class="link" href="{{ route($routeName.$prev) }}">&larr; {{ __('installer::installer.back') }}</a>
    @else
        <span></span>
    @endif
    @if ($canContinue && $next)
        <a class="btn" href="{{ route($routeName.$next) }}">{{ __('installer::installer.continue') }} &rarr;</a>
    @else
        <a class="btn" href="{{ url()->current() }}">{{ __('installer::installer.check_again') }}</a>
    @endif
</div>
