@extends('guru.layout')

@section('judul', 'Dashboard LMS')

@section('konten')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $totalMapel = $mapel->count();
        $totalKelas = $mapel->pluck('kelas_id')->filter()->unique()->count();
        $totalMateri = $mapel->sum('materials_count');
        $totalTugas = $mapel->sum('tugas_count');
        $totalBelumDinilai = collect($belumDinilai)->sum();
    @endphp

    <div class="page-head">
        <div>
            <h1>{{ $isAdmin ? 'Kelola LMS Sekolah' : 'Dashboard Guru' }}</h1>
            <p class="sub">{{ $isAdmin ? 'Pantau dan kelola mapel, materi, tugas, serta rekap nilai per kelas.' : 'Ruang kerja mapel yang kamu ampu tahun ajaran ini.' }}</p>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <span>Mapel aktif</span>
            <strong>{{ $totalMapel }}</strong>
        </div>
        <div class="summary-card">
            <span>Kelas</span>
            <strong>{{ $totalKelas }}</strong>
        </div>
        <div class="summary-card">
            <span>Materi</span>
            <strong>{{ $totalMateri }}</strong>
        </div>
        <div class="summary-card">
            <span>Belum dinilai</span>
            <strong>{{ $totalBelumDinilai }}</strong>
        </div>
    </div>

    <div class="toolbar">
        <div>
            <h2 style="font-family:'Outfit',sans-serif;font-size:20px;margin-bottom:3px;">Daftar Mapel</h2>
            <p class="sub">Buka mapel untuk mengatur materi, tugas, dan rekap nilai.</p>
        </div>
        <input class="searchbox" id="mapelSearch" type="text" placeholder="Cari mapel atau kelas">
    </div>

    @if($mapel->isEmpty())
        <div class="empty-state">
            {{ $isAdmin ? 'Belum ada mapel yang dibuat. Tambahkan mapel ke kelas dari menu Mapel per Kelas.' : 'Belum ada mapel yang ditugaskan ke akun ini.' }}
        </div>
    @else
        <div class="grid" id="mapelGrid">
            @foreach($mapel as $m)
                @php
                    $pending = $belumDinilai[$m->id] ?? 0;
                    $namaMapel = $m->mapel?->nama ?? $m->title;
                    $namaKelas = $m->kelas?->nama ?? 'Tanpa kelas';
                    $searchText = strtolower($namaMapel . ' ' . $namaKelas);
                @endphp
                <div class="card mapel-card" data-search="{{ $searchText }}">
                    <div class="mapel-top">
                        <div>
                            <div class="mapel-title">{{ $namaMapel }}</div>
                            <div class="mapel-meta">{{ $namaKelas }}</div>
                        </div>
                        @if($pending > 0)
                            <span class="chip chip-orange">{{ $pending }} belum dinilai</span>
                        @else
                            <span class="chip chip-teal">Tuntas</span>
                        @endif
                    </div>

                    <div class="metric-row">
                        <div class="metric">
                            <b>{{ $m->materials_count }}</b>
                            <span>Materi</span>
                        </div>
                        <div class="metric">
                            <b>{{ $m->tugas_count }}</b>
                            <span>Tugas</span>
                        </div>
                        <div class="metric">
                            <b>{{ $m->quizzes_count }}</b>
                            <span>Kuis</span>
                        </div>
                    </div>

                    <div class="card-actions">
                        <a class="btn" href="{{ route('guru.materi.index', $m->id) }}">Materi</a>
                        <a class="btn-outline" href="{{ route('guru.tugas.index', $m->id) }}">Tugas</a>
                        <a class="btn-outline" href="{{ route('guru.rekap', $m->id) }}">Rekap</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <script>
        const input = document.getElementById('mapelSearch');
        const cards = Array.from(document.querySelectorAll('[data-search]'));
        if (input) {
            input.addEventListener('input', () => {
                const q = input.value.toLowerCase().trim();
                cards.forEach((card) => {
                    card.style.display = card.dataset.search.includes(q) ? '' : 'none';
                });
            });
        }
    </script>
@endsection
