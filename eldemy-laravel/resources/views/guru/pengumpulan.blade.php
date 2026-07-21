@extends('guru.layout')

@section('judul', 'Koreksi — ' . $tugas->judul)

@section('konten')
    <div class="breadcrumb"><a href="{{ route('guru.dashboard') }}">Dashboard</a> / <a href="{{ route('guru.tugas.index', $course->id) }}">Tugas</a> / Koreksi</div>
    <h1>{{ $tugas->judul }}</h1>
    <p class="sub">{{ $course->mapel?->nama ?? $course->title }} · Kelas {{ $course->kelas?->nama }} · {{ $pengumpulan->count() }} terkumpul, {{ $belumKumpul->count() }} belum</p>

    @foreach($pengumpulan as $p)
        <div class="card">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <b>{{ $p->siswa?->name }}</b>
                <span class="chip chip-abu">{{ $p->siswa?->nis }}</span>
                <span class="chip {{ $p->status === 'Terlambat' ? 'chip-orange' : 'chip-teal' }}">{{ $p->status }}</span>
                <span style="color:#999;font-size:13px">{{ $p->submitted_at?->format('d M Y H:i') }}</span>
                @if($p->nilai !== null)<span class="chip chip-pink" style="margin-left:auto">Nilai: {{ $p->nilai }}</span>@endif
            </div>

            <div style="margin:12px 0;font-size:14px">
                @if($p->konten_teks)<div style="background:#fdf8f0;border-radius:10px;padding:12px;white-space:pre-wrap">{{ $p->konten_teks }}</div>@endif
                @if($p->link)<div style="margin-top:8px">🔗 <a href="{{ $p->link }}" target="_blank" style="color:#F06292;font-weight:600">{{ $p->link }}</a></div>@endif
                @if($p->file_path)<div style="margin-top:8px">📎 <a href="{{ asset($p->file_path) }}" target="_blank" style="color:#F06292;font-weight:600">Lihat lampiran</a></div>@endif
            </div>

            <form method="POST" action="{{ route('guru.nilai', $p->id) }}" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
                @csrf
                <div style="width:110px">
                    <label style="margin-top:0">Nilai (0-100)</label>
                    <input type="number" name="nilai" min="0" max="100" value="{{ $p->nilai }}" required>
                </div>
                <div style="flex:1;min-width:220px">
                    <label style="margin-top:0">Feedback (opsional)</label>
                    <input type="text" name="feedback" value="{{ $p->feedback }}" placeholder="Catatan untuk siswa...">
                </div>
                <button class="btn" type="submit">Simpan</button>
            </form>
        </div>
    @endforeach

    @if($pengumpulan->isEmpty())
        <div class="card" style="color:#999">Belum ada siswa yang mengumpulkan.</div>
    @endif

    @if($belumKumpul->isNotEmpty())
        <div class="card">
            <b style="font-size:14px">Belum mengumpulkan ({{ $belumKumpul->count() }}):</b>
            <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:6px">
                @foreach($belumKumpul as $s)<span class="chip chip-abu">{{ $s->name }} · {{ $s->nis }}</span>@endforeach
            </div>
        </div>
    @endif
@endsection
