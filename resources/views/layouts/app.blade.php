<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Docs') · Ajaia Docs</title>
    <style>
        :root { --bg:#f6f7f9; --card:#fff; --text:#1f2328; --muted:#656d76; --line:#d8dee4; --accent:#1a73e8; --danger:#cf222e; --ok:#1a7f37; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background:var(--bg); color:var(--text); }
        header.top { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 20px; background:var(--card); border-bottom:1px solid var(--line); }
        header.top a.brand { font-weight:700; color:var(--text); text-decoration:none; }
        main { max-width: 980px; margin: 24px auto; padding: 0 16px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:10px; padding:18px; margin-bottom:18px; }
        h1,h2 { margin: 0 0 12px; }
        h2 { font-size: 1.05rem; }
        .muted { color: var(--muted); font-size: .9rem; }
        .btn { display:inline-flex; align-items:center; gap:6px; border:1px solid var(--line); background:#fff; color:var(--text); padding:7px 12px; border-radius:6px; cursor:pointer; font-size:.9rem; text-decoration:none; }
        .btn.primary { background:var(--accent); border-color:var(--accent); color:#fff; }
        .btn.danger { color:var(--danger); }
        .btn:disabled { opacity:.6; cursor:default; }
        input[type=text], input[type=email], input[type=password] { padding:7px 10px; border:1px solid var(--line); border-radius:6px; font-size:.95rem; }
        .row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        .flash { padding:10px 14px; border-radius:6px; margin-bottom:16px; }
        .flash.ok { background:#dafbe1; color:var(--ok); }
        .flash.err { background:#ffebe9; color:var(--danger); }
        table { width:100%; border-collapse: collapse; }
        td, th { text-align:left; padding:9px 6px; border-bottom:1px solid var(--line); font-size:.93rem; }
        th { color:var(--muted); font-weight:600; }
        .badge { font-size:.75rem; padding:2px 8px; border-radius:99px; background:#eef1f4; color:var(--muted); }
        .badge.owner { background:#ddf4ff; color:#0969da; }
        .badge.shared { background:#fbefff; color:#8250df; }
    </style>
    @stack('head')
</head>
<body>
<header class="top">
    <a class="brand" href="{{ route('documents.index') }}">📝 Ajaia Docs</a>
    @auth
        <div class="row">
            <span class="muted">Signed in as <strong>{{ auth()->user()->name }}</strong></span>
            <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn" type="submit">Log out</button></form>
        </div>
    @endauth
</header>
<main>
    @if (session('status'))
        <div class="flash ok" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash err" role="alert">{{ $errors->first() }}</div>
    @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
