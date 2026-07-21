<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('judul', 'Dashboard Guru') — Eldemy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; }
        :root {
            --pink: #F06292;
            --pink-deep: #c92f6b;
            --ink: #171722;
            --muted: #747482;
            --line: #f4d7e1;
            --paper: #fff;
            --soft: #fff8fb;
            --teal: #187a74;
            --teal-bg: #e4f4f2;
            --orange: #a85d10;
            --orange-bg: #fff0dc;
        }
        body { font-family: 'Inter', sans-serif; background: var(--soft); color: var(--ink); }
        a { text-decoration: none; color: inherit; }
        .shell { min-height:100vh; }
        .sidebar { width:250px; background:#fff; border-right:1px solid var(--line); padding:22px 16px; position:fixed; top:0; bottom:0; left:0; display:flex; flex-direction:column; overflow-y:auto; }
        .brand { font-family:'Outfit',sans-serif; font-weight:800; font-size:22px; color:var(--pink); padding:0 8px 4px; }
        .brand span { display:block; font-size:11px; font-weight:800; color:#a6788c; letter-spacing:1px; text-transform:uppercase; }
        .nav { margin-top:22px; display:flex; flex-direction:column; gap:4px; flex:1; }
        .nav-label { font-size:11px; font-weight:800; color:#b891a1; text-transform:uppercase; letter-spacing:.5px; padding:14px 10px 4px; }
        .nav a { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:8px; font-size:14px; font-weight:700; color:#54424b; }
        .nav a:hover { background:#fff3f8; color:var(--pink-deep); }
        .nav a.active { background:var(--pink-deep); color:#fff; box-shadow:0 8px 18px rgba(201,47,107,.18); }
        .nav .ic { width:20px; text-align:center; }
        .sidebar-bottom { border-top:1px solid #f2f0ea; padding-top:14px; }
        .who { font-size:13px; padding:0 10px 10px; }
        .who b { display:block; color:var(--ink); }
        .who span { color:#999; font-size:11.5px; }
        .btn-logout { width:100%; background:#ffeaea; border:0; border-radius:10px; color:#c93030; font:inherit; font-weight:700; cursor:pointer; padding:10px; }
        .wrap { margin-left:250px; width:calc(100% - 250px); min-width:0; padding:28px 32px 60px; }
        h1 { font-family: 'Outfit', sans-serif; font-size: 28px; margin-bottom: 5px; letter-spacing: 0; }
        .sub { color: var(--muted); font-size: 14px; margin-bottom: 0; }
        .card { background: var(--paper); border: 1px solid var(--line); border-radius: 8px; padding: 16px; margin-bottom: 14px; }
        .flash { background: var(--teal-bg); color: var(--teal); border-radius: 8px; padding: 12px 16px; margin-bottom: 18px; font-size: 14px; font-weight: 700; }
        .btn { display: inline-flex; align-items:center; justify-content:center; background: var(--pink-deep); color: #fff; border: 0; border-radius: 8px; padding: 9px 14px; font: inherit; font-weight: 800; font-size: 13px; cursor: pointer; min-height: 36px; }
        .btn-outline { display: inline-flex; align-items:center; justify-content:center; border: 1px solid var(--line); color: var(--pink-deep); border-radius: 8px; padding: 8px 12px; font-weight: 800; font-size: 13px; background: #fff; cursor: pointer; min-height: 34px; }
        .btn-outline:hover { background: var(--soft); border-color: #f3abc1; }
        .btn-kecil { font-size: 12.5px; padding: 6px 10px; min-height: 30px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; color: #999; font-size: 12px; text-transform: uppercase; letter-spacing: .4px; padding: 8px 10px; border-bottom: 2px solid var(--line); }
        td { padding: 11px 10px; border-bottom: 1px solid #f8e7ed; vertical-align: top; }
        .chip { display: inline-block; padding: 4px 9px; border-radius: 999px; font-size: 12px; font-weight: 800; }
        .chip-pink { background: #fce4ec; color: var(--pink-deep); }
        .chip-teal { background: var(--teal-bg); color: var(--teal); }
        .chip-orange { background: var(--orange-bg); color: var(--orange); }
        .chip-abu { background: #f2f0ea; color: #999; }
        input[type=text], input[type=number], input[type=datetime-local], input[type=url], input[type=file], select, textarea { width: 100%; border: 1px solid var(--line); border-radius: 8px; padding: 10px 12px; font: inherit; font-size: 14px; background:#fff; }
        label { display: block; font-size: 13px; font-weight: 600; color: #666; margin: 14px 0 6px; }
        .err { color: #e53935; font-size: 13px; margin-top: 4px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 14px; align-items:stretch; }
        .breadcrumb { font-size: 13px; color: #999; margin-bottom: 16px; }
        .breadcrumb a { color: var(--pink); font-weight: 600; }
        .page-head { display:flex; align-items:flex-end; justify-content:space-between; gap:18px; margin-bottom:18px; }
        .summary-grid { display:grid; grid-template-columns: repeat(4, minmax(130px, 1fr)); gap:12px; margin-bottom:18px; }
        .summary-card { background:#fff; border:1px solid var(--line); border-radius:8px; padding:14px; }
        .summary-card span { color:var(--muted); font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:.4px; }
        .summary-card strong { display:block; font-family:'Outfit',sans-serif; font-size:25px; margin-top:6px; color:var(--ink); }
        .toolbar { display:grid; grid-template-columns:minmax(240px, 1fr) minmax(260px, 380px); gap:16px; align-items:end; margin-bottom:12px; }
        .searchbox { width:100%; background:#fff; border:1px solid var(--line); border-radius:8px; padding:10px 12px; font:inherit; font-size:14px; }
        .mapel-card { display:flex; flex-direction:column; gap:12px; min-height:184px; margin-bottom:0; }
        .mapel-top { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; }
        .mapel-title { font-family:'Outfit',sans-serif; font-size:18px; font-weight:800; line-height:1.2; }
        .mapel-meta { color:var(--muted); font-size:13px; margin-top:4px; }
        .metric-row { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; }
        .metric { background:#fbfaf8; border:1px solid #f1e7dc; border-radius:8px; padding:9px; }
        .metric b { display:block; font-size:18px; font-family:'Outfit',sans-serif; }
        .metric span { color:var(--muted); font-size:11.5px; font-weight:700; }
        .card-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:auto; }
        .empty-state { background:#fff; border:1px dashed var(--line); border-radius:8px; padding:24px; color:var(--muted); }
        @media (max-width: 760px) {
            .sidebar { position:static; width:100%; min-height:auto; border-right:0; border-bottom:1px solid var(--line); }
            .wrap { margin-left:0; width:100%; padding:22px 14px 44px; }
            .page-head { align-items:flex-start; flex-direction:column; }
            .summary-grid { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
            .toolbar { grid-template-columns:1fr; align-items:stretch; }
            .searchbox { max-width:none; }
        }
    </style>
</head>
<body>
    @php
        $user = auth()->user();
        $isAdminMode = $user?->isAdmin();
    @endphp
    <div class="shell">
        <aside class="sidebar">
            <a href="{{ route('guru.dashboard') }}" class="brand">Eldemy<span>{{ $isAdminMode ? 'Mode Guru' : 'LMS Guru' }}</span></a>
            <nav class="nav">
                @if($isAdminMode)
                    <a href="{{ route('admin.dashboard') }}">
                        <span class="ic">▦</span> <span>Dashboard Admin</span>
                    </a>
                    <div class="nav-label">Mode Role</div>
                @endif
                <a href="{{ route('guru.dashboard') }}" class="{{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
                    <span class="ic">📝</span> <span>Dashboard LMS</span>
                </a>
                <a href="{{ route('guru.rapor.index') }}" class="{{ request()->routeIs('guru.rapor.*') ? 'active' : '' }}">
                    <span class="ic">📊</span> <span>Rapor</span>
                </a>
            </nav>
            <div class="sidebar-bottom">
                <div class="who">
                    <b>{{ $user->name }}</b>
                    <span>{{ $isAdminMode ? 'Admin mode Guru' : 'Guru LMS' }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-logout">Keluar</button></form>
            </div>
        </aside>
        <main class="wrap">
            @if(session('sukses'))<div class="flash">{{ session('sukses') }}</div>@endif
            @yield('konten')
        </main>
    </div>
</body>
</html>
