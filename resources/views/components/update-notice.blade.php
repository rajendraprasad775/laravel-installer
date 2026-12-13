<div role="status" style="display:flex;gap:1rem;align-items:center;justify-content:space-between;border:1px solid #c7d2fe;background:#eef2ff;color:#1e1b4b;border-radius:10px;padding:.75rem 1rem;font-size:.92rem">
    <span>
        <strong>{{ __('installer::installer.update.available', ['version' => $latest['version']]) }}</strong>
        {{ __('installer::installer.update.current', ['current' => $current]) }}
        @if ($latest['changelog'])<br><span style="opacity:.8">{{ \Illuminate\Support\Str::limit($latest['changelog'], 160) }}</span>@endif
    </span>
    @if ($latest['download_url'])
        <a href="{{ $latest['download_url'] }}" target="_blank" rel="noopener" style="font-weight:600;color:#4338ca;white-space:nowrap">{{ __('installer::installer.update.download') }} &rarr;</a>
    @endif
</div>
