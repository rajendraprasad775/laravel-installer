<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('installer::installer.title', ['app' => $appName]) }}</title>
    @php($accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) config('installer.accent_color')) ? config('installer.accent_color') : '#7c3aed')
    <style>
        :root { --accent: {{ $accent }}; --text: #0f172a; --muted: #64748b; --line: #e2e8f0; --bg: #f1f5f9; --ok: #10b981; --bad: #e11d48; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--text); background: var(--bg); line-height: 1.5; }
        .shell { display: grid; grid-template-columns: 19rem 1fr; min-height: 100vh; }
        aside { background: #fff; border-right: 1px solid var(--line); padding: 2rem 1.75rem; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; }
        .brand { display: flex; align-items: center; gap: .75rem; font-weight: 700; font-size: 1.05rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--line); margin-bottom: 1.5rem; }
        .brand img { height: 36px; width: auto; border-radius: 8px; }
        .steps { list-style: none; margin: 0; padding: 0; }
        .steps li { display: flex; gap: .85rem; align-items: center; padding: .55rem 0; color: var(--muted); font-size: .95rem; position: relative; }
        .steps li:not(:last-child)::after { content: ""; position: absolute; left: 13.5px; top: 2.2rem; height: calc(100% - 1.7rem); width: 1px; background: var(--line); }
        .dot { width: 28px; height: 28px; border-radius: 999px; display: grid; place-items: center; font-size: .8rem; font-weight: 600; border: 1px solid var(--line); background: #fff; flex: none; }
        .steps li.done { color: var(--text); }
        .steps li.done .dot { background: var(--ok); border-color: var(--ok); color: #fff; }
        .steps li.on { color: var(--text); font-weight: 600; }
        .steps li.on .dot { background: var(--accent); border-color: var(--accent); color: #fff; }
        .help { margin-top: auto; color: var(--muted); font-size: .82rem; border-top: 1px solid var(--line); padding-top: 1rem; }
        main { padding: 3rem 2rem; }
        .wrap { max-width: 42rem; margin: 0 auto; }
        .kicker { color: var(--muted); font-size: .8rem; }
        h1 { font-size: 1.75rem; margin: .25rem 0 .35rem; letter-spacing: -.01em; }
        .intro { color: var(--muted); margin: 0 0 1.5rem; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 1.75rem; }
        .actions { display: flex; justify-content: space-between; align-items: center; margin: 1.75rem -1.75rem -1.75rem; padding: 1rem 1.75rem; border-top: 1px solid var(--line); background: #f8fafc; border-radius: 0 0 14px 14px; }
        .btn { display: inline-flex; align-items: center; gap: .4rem; background: var(--accent); color: #fff; border: 0; border-radius: 9px; padding: .65rem 1.15rem; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
        .btn[disabled], .btn.off { opacity: .45; pointer-events: none; }
        .link { color: var(--muted); text-decoration: none; font-weight: 500; }
        .rows { border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
        .row { display: flex; justify-content: space-between; align-items: center; padding: .7rem 1rem; border-bottom: 1px solid var(--line); font-size: .95rem; }
        .row:last-child { border-bottom: 0; }
        .pill { font-size: .75rem; font-weight: 600; border-radius: 999px; padding: .15rem .6rem; }
        .pill.ok { background: #d1fae5; color: #047857; } .pill.bad { background: #ffe4e6; color: #be123c; }
        label { display: block; font-weight: 600; font-size: .9rem; margin: 1rem 0 .35rem; }
        input, select { width: 100%; padding: .65rem .8rem; border: 1px solid #cbd5e1; border-radius: 9px; font: inherit; background: #fff; }
        input:focus, select:focus { outline: 2px solid var(--accent); outline-offset: 1px; border-color: transparent; }
        .hint { color: var(--muted); font-size: .82rem; margin-top: .3rem; }
        .grid2 { display: grid; grid-template-columns: 2fr 1fr; gap: 0 1rem; }
        .note { border-radius: 10px; padding: .8rem 1rem; margin-bottom: 1.25rem; font-size: .92rem; }
        .note.error { background: #fff1f2; color: #9f1239; border: 1px solid #fecdd3; }
        .note.success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .note.warning { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .note.info { background: #f8fafc; color: var(--text); border: 1px solid var(--line); }
        .err { color: var(--bad); font-size: .82rem; margin-top: .3rem; }
        ul.need { margin: 0; padding-left: 1.2rem; } ul.need li { margin: .3rem 0; }
        @media (max-width: 860px) { .shell { grid-template-columns: 1fr; } aside { position: static; height: auto; padding: 1.25rem; } .steps { display: none; } .help { display: none; } main { padding: 1.5rem 1rem; } .brand { margin-bottom: 0; padding-bottom: 0; border: 0; } }
    </style>
</head>
<body>
<div class="shell">
    <aside>
        <div class="brand">
            @if (config('installer.logo'))
                <img src="{{ \Illuminate\Support\Str::startsWith(config('installer.logo'), ['http://', 'https://']) ? config('installer.logo') : asset(config('installer.logo')) }}" alt="">
            @endif
            <span>{{ $appName }}</span>
        </div>
        @isset($steps)
            <ol class="steps">
                @foreach ($steps as $i => $step)
                    <li class="{{ $step === $current ? 'on' : (($done[$step] ?? false) ? 'done' : '') }}">
                        <span class="dot">{!! ($done[$step] ?? false) && $step !== $current ? '&#10003;' : $i + 1 !!}</span>
                        {{ __('installer::installer.steps.'.$step) }}
                    </li>
                @endforeach
            </ol>
        @endisset
        <p class="help">{{ __('installer::installer.help') }}</p>
    </aside>
    <main>
        <div class="wrap">
            @isset($steps)
                <div class="kicker">{{ __('installer::installer.step_of', ['current' => $currentIndex + 1, 'total' => count($steps)]) }}</div>
            @endisset
            <h1>@yield('heading')</h1>
            <p class="intro">@yield('intro')</p>

            @foreach (['error', 'warning', 'success'] as $tone)
                @if (session('installer_'.$tone))
                    <div class="note {{ $tone }}" role="{{ $tone === 'error' ? 'alert' : 'status' }}">{{ session('installer_'.$tone) }}</div>
                @endif
            @endforeach

            <div class="card">
                @yield('body')
            </div>
        </div>
    </main>
</div>
</body>
</html>
