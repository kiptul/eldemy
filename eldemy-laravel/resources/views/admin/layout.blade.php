<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('judul', 'Dashboard Admin') — Eldemy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; }
        :root {
            --pink: #F06292;
            --pink-deep: #c92f6b;
            --pink-soft: #fff3f8;
            --pink-line: #f7cfe0;
            --cream: #fff8fb;
            --ink: #221725;
            --muted: #7c6f78;
        }
        body { font-family: 'Inter', sans-serif; background: var(--cream); color: var(--ink); }
        a { text-decoration: none; color: inherit; }

        .shell { display: flex; min-height: 100vh; }

        /* Topbar (mobile only) */
        .topbar { display: none; }
        .nav-toggle-cb { position: absolute; opacity: 0; pointer-events: none; }
        .scrim { display: none; }

        /* Sidebar */
        .sidebar { width: 250px; background: #fff; border-right: 1px solid var(--pink-line); padding: 22px 16px; position: fixed; top: 0; bottom: 0; left: 0; z-index: 40; display: flex; flex-direction: column; overflow-y: auto; transition: transform .25s ease; }
        .sidebar .brand { font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 22px; color: var(--pink); padding: 0 8px 4px; }
        .sidebar .brand span { display: block; font-size: 11px; font-weight: 700; color: #a6788c; letter-spacing: 1px; text-transform: uppercase; }
        .nav { margin-top: 22px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
        .nav-label { font-size: 11px; font-weight: 800; color: #b891a1; text-transform: uppercase; letter-spacing: .5px; padding: 14px 10px 4px; }
        .nav a { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 8px; font-size: 14px; font-weight: 700; color: #54424b; }
        .nav a:hover { background: #fdf0f5; color: var(--pink-deep); }
        .nav a.active { background: var(--pink-deep); color: #fff; box-shadow: 0 8px 18px rgba(201,47,107,.18); }
        .nav a .ic { font-size: 16px; width: 20px; text-align: center; }
        .role-switch { background: #fff7fb; border: 1px solid var(--pink-line); border-radius: 8px; padding: 8px; display: grid; gap: 4px; }
        .role-switch a { padding: 9px 10px; }
        .sidebar .bottom { border-top: 1px solid #f2f0ea; padding-top: 14px; }
        .sidebar .who { font-size: 13px; padding: 0 10px 10px; }
        .sidebar .who b { display: block; color: var(--ink); }
        .sidebar .who span { color: #999; font-size: 11.5px; }
        .btn-logout { width: 100%; background: #ffeaea; color: #e53935; border: 0; border-radius: 10px; padding: 10px; font: inherit; font-weight: 700; font-size: 13.5px; cursor: pointer; }

        /* Main */
        .main { margin-left: 250px; flex: 1; padding: 28px 32px 60px; }
        h1 { font-family: 'Outfit', sans-serif; font-size: 28px; margin-bottom: 4px; letter-spacing: 0; }
        .sub { color: var(--muted); font-size: 14px; margin-bottom: 24px; }
        .flash { background: #e0f2f1; color: #2e8b83; border-radius: 12px; padding: 12px 16px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .flash-err { background: #ffeaea; color: #c0392b; }

        .card { background: #fff; border: 1px solid var(--pink-line); border-radius: 8px; padding: 18px; }
        .btn { display: inline-block; background: var(--pink-deep); color: #fff; border: 0; border-radius: 8px; padding: 10px 18px; font: inherit; font-weight: 800; font-size: 14px; cursor: pointer; box-shadow: 0 8px 18px rgba(201,47,107,.18); }
        .btn-outline { display: inline-block; border: 1.5px solid var(--pink); color: var(--pink-deep); border-radius: 8px; padding: 8px 14px; font-weight: 800; font-size: 13px; background: #fff; cursor: pointer; }
        .btn-danger { background: #ffeaea; color: #e53935; box-shadow: none; }
        .btn-kecil { font-size: 12.5px; padding: 6px 12px; }

        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; color: #a08f98; font-size: 12px; text-transform: uppercase; letter-spacing: .4px; padding: 10px; border-bottom: 2px solid var(--pink-line); }
        td { padding: 12px 10px; border-bottom: 1px solid #fbe5ef; vertical-align: middle; }
        .chip { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 700; }
        .chip-pink { background: #fce4ec; color: var(--pink-deep); }
        .chip-teal { background: #e0f2f1; color: #2e8b83; }
        .chip-orange { background: #fff3e0; color: #e08a1e; }
        .chip-abu { background: #f2f0ea; color: #999; }
        .chip-blue { background: #e8eefc; color: #3a6ad4; }

        label { display: block; font-size: 13px; font-weight: 600; color: #666; margin: 14px 0 6px; }
        input[type=text], input[type=email], input[type=password], input[type=number], input[type=date], select, textarea {
            width: 100%; border: 1px solid #fce4ec; border-radius: 10px; padding: 10px 12px; font: inherit; font-size: 14px; background: #fff;
        }
        .err { color: #e53935; font-size: 13px; margin-top: 4px; }
        .breadcrumb { font-size: 13px; color: #999; margin-bottom: 16px; }
        .breadcrumb a { color: var(--pink); font-weight: 600; }

        /* Dashboard grids (responsive) */
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 14px; margin-bottom: 22px; }
        .two-col { display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; }
        .admin-head { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; margin-bottom:18px; }
        .admin-title { display:flex; flex-direction:column; gap:4px; }
        .admin-title h1 { margin:0; }
        .admin-meta { color:var(--muted); font-size:13px; font-weight:700; }
        .stat-card { min-height:108px; display:flex; flex-direction:column; justify-content:space-between; background:linear-gradient(180deg,#fff,#fff7fb); }
        .stat-label { color:#8a7180; font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:.35px; }
        .stat-value { font-family:'Outfit',sans-serif; font-size:30px; font-weight:800; color:var(--pink-deep); margin-top:10px; }
        .stat-note { color:#a88b99; font-size:12px; margin-top:2px; }
        .panel-title { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:12px; }
        .panel-title h3 { font-family:'Outfit',sans-serif; font-size:18px; }
        .panel-link { color:var(--pink-deep); font-size:13px; font-weight:800; }
        .dashboard-grid { display:grid; grid-template-columns:1.3fr .9fr; gap:16px; margin-top:16px; }
        .wide-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; }
        .compact-table td { padding-top:10px; padding-bottom:10px; }
        .role-pill { display:inline-block; min-width:70px; text-align:center; }
        .pagination-wrap { display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; margin-top:16px; }
        .pagination-summary { color:#8f7b86; font-size:13px; font-weight:700; }
        .pagination-links { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
        .page-link { min-width:36px; height:36px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--pink-line); border-radius:8px; padding:0 12px; background:#fff; color:var(--pink-deep); font-size:13px; font-weight:800; }
        .page-link:hover { border-color:var(--pink); background:var(--pink-soft); }
        .page-link.active { background:var(--pink-deep); border-color:var(--pink-deep); color:#fff; box-shadow:0 8px 18px rgba(201,47,107,.16); }
        .page-link.disabled { color:#c2adb8; background:#fff8fb; pointer-events:none; box-shadow:none; }

        @media (max-width: 800px) {
            .topbar { display: flex; align-items: center; gap: 12px; position: fixed; top: 0; left: 0; right: 0; height: 56px; padding: 0 14px; background: #fff; border-bottom: 1px solid #fce4ec; z-index: 30; }
            .topbar .hamburger { font-size: 22px; line-height: 1; color: var(--pink-deep); cursor: pointer; padding: 6px; margin: -6px; }
            .topbar .topbar-brand { font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 20px; color: var(--pink); }

            .sidebar { transform: translateX(-100%); box-shadow: 0 0 40px rgba(0,0,0,.18); }
            .nav-toggle-cb:checked ~ .shell .sidebar { transform: translateX(0); }
            .nav-toggle-cb:checked ~ .shell .scrim { display: block; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 35; }

            .main { margin-left: 0; padding: 72px 16px 40px; }
            .two-col { grid-template-columns: 1fr; }
            .admin-head, .dashboard-grid, .wide-grid { grid-template-columns:1fr; display:grid; }
            .pagination-wrap { align-items:flex-start; }
        }
        @media (max-width: 420px) {
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
<input type="checkbox" id="navToggle" class="nav-toggle-cb">
<div class="shell">
    <header class="topbar">
        <label for="navToggle" class="hamburger" aria-label="Menu">☰</label>
        <span class="topbar-brand">Eldemy</span>
    </header>
    <label for="navToggle" class="scrim"></label>
    <aside class="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="brand">Eldemy<span>Admin Panel</span></a>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="ic">▦</span> <span>Dashboard</span>
            </a>
            <div class="nav-label">Mode Role</div>
            <div class="role-switch">
                <a href="{{ route('instructor.dashboard') }}" class="{{ request()->routeIs('instructor.dashboard') ? 'active' : '' }}">
                    <span class="ic">🎬</span> <span>Mode Instruktur</span>
                </a>
                <a href="{{ route('guru.dashboard') }}" class="{{ request()->routeIs('guru.dashboard') ? 'active' : '' }}">
                    <span class="ic">📝</span> <span>Mode Guru</span>
                </a>
            </div>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <span class="ic">👥</span> <span>Kelola User</span>
            </a>
            <a href="{{ route('admin.import.siswa') }}" class="{{ request()->routeIs('admin.import.*') ? 'active' : '' }}">
                <span class="ic">📥</span> <span>Import Siswa</span>
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="{{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                <span class="ic">📊</span> <span>Laporan</span>
            </a>
            <div class="nav-label">Data Sekolah</div>
            <a href="{{ route('admin.pengampu.index') }}" class="{{ request()->routeIs('admin.pengampu.*') ? 'active' : '' }}">
                <span class="ic">🧑‍🏫</span> <span>Mapel per Kelas</span>
            </a>
            <a href="{{ route('admin.master.kelas') }}" class="{{ request()->routeIs('admin.master.kelas') ? 'active' : '' }}">
                <span class="ic">🏫</span> <span>Kelas</span>
            </a>
            <a href="{{ route('admin.master.mapel') }}" class="{{ request()->routeIs('admin.master.mapel') ? 'active' : '' }}">
                <span class="ic">📚</span> <span>Mapel</span>
            </a>
            <a href="{{ route('admin.master.jurusan') }}" class="{{ request()->routeIs('admin.master.jurusan') ? 'active' : '' }}">
                <span class="ic">🎯</span> <span>Jurusan</span>
            </a>
            <a href="{{ route('admin.master.tahun') }}" class="{{ request()->routeIs('admin.master.tahun') ? 'active' : '' }}">
                <span class="ic">📅</span> <span>Tahun Ajaran</span>
            </a>
            <div class="nav-label">Marketplace</div>
            <a href="{{ route('admin.kursus.index') }}" class="{{ request()->routeIs('admin.kursus.*') ? 'active' : '' }}">
                <span class="ic">🛒</span> <span>Kursus (Oversight)</span>
            </a>
        </nav>
        <div class="bottom">
            <div class="who">
                <b>{{ auth()->user()->name }}</b>
                <span>Admin</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn-logout">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="main">
        @if(session('sukses'))<div class="flash">{{ session('sukses') }}</div>@endif
        @if(session('error') || $errors->has('error'))<div class="flash flash-err">{{ session('error') ?? $errors->first('error') }}</div>@endif
        @yield('konten')
    </main>
</div>
</body>
</html>
