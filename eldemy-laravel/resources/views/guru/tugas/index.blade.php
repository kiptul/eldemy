@extends('guru.layout')

@section('judul', 'Tugas — ' . ($course->mapel?->nama ?? $course->title))

@section('konten')
    <div class="breadcrumb"><a href="{{ route('guru.dashboard') }}">Dashboard</a> / Tugas</div>
    <h1>{{ $course->mapel?->nama ?? $course->title }} <span style="color:#999;font-size:16px">· Kelas {{ $course->kelas?->nama }}</span></h1>
    <p class="sub">Kelola tugas dan lihat pengumpulan siswa.</p>

    <a class="btn" href="{{ route('guru.tugas.create', $course->id) }}">+ Buat Tugas</a>

    <div class="card" style="margin-top:16px">
        <table>
            <tr><th>Judul</th><th>Jenis</th><th>Tenggat</th><th>Jendela Pengumpulan</th><th>Masuk</th><th></th></tr>
            @forelse($tugas as $t)
                <tr>
                    <td style="font-weight:600">{{ $t->judul }}</td>
                    <td><span class="chip chip-abu">{{ $t->tipe }}</span></td>
                    <td>{{ $t->tenggat?->format('d M Y H:i') ?? '-' }}</td>
                    <td style="font-size:13px;color:#666">
                        {{ $t->buka_pengumpulan?->format('d M H:i') ?? '−∞' }} → {{ $t->tutup_pengumpulan?->format('d M H:i') ?? '∞' }}
                    </td>
                    <td><span class="chip chip-pink">{{ $t->pengumpulan_count }}</span></td>
                    <td style="white-space:nowrap">
                        <a class="btn-outline btn-kecil" href="{{ route('guru.pengumpulan', [$course->id, $t->id]) }}">Koreksi</a>
                        <a class="btn-outline btn-kecil" href="{{ route('guru.tugas.edit', [$course->id, $t->id]) }}">Edit</a>
                        <form method="POST" action="{{ route('guru.tugas.destroy', [$course->id, $t->id]) }}" style="display:inline" onsubmit="return confirm('Hapus tugas ini beserta pengumpulannya?')">
                            @csrf @method('DELETE')
                            <button class="btn-outline btn-kecil" style="border-color:#e53935;color:#e53935">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="color:#999">Belum ada tugas. Klik "+ Buat Tugas".</td></tr>
            @endforelse
        </table>
    </div>
@endsection
