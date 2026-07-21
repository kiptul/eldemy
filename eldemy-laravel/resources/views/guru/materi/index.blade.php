@extends('guru.layout')

@section('judul', 'Materi - ' . ($course->mapel?->nama ?? $course->title))

@section('konten')
    <div class="breadcrumb"><a href="{{ route('guru.dashboard') }}">Dashboard</a> / Materi</div>
    <div class="page-head">
        <div>
            <h1>{{ $course->mapel?->nama ?? $course->title }}</h1>
            <p class="sub">Kelas {{ $course->kelas?->nama ?? '-' }} · Kelola materi belajar dan kuis mapel.</p>
        </div>
        <a class="btn" href="{{ route('guru.materi.create', $course->id) }}">Tambah Materi</a>
    </div>

    <div class="card">
        <table>
            <tr><th>Materi</th><th>Tipe</th><th>Urutan</th><th style="width:220px;"></th></tr>
            @forelse($course->materials as $material)
                <tr>
                    <td style="font-weight:700">{{ $material->title }}</td>
                    <td><span class="chip chip-pink">{{ $material->type === 'video' ? 'Video' : 'Modul' }}</span></td>
                    <td>{{ $material->order }}</td>
                    <td style="white-space:nowrap">
                        <a class="btn-outline btn-kecil" href="{{ route('guru.kuis.index', [$course->id, $material->id]) }}">Kuis</a>
                        <a class="btn-outline btn-kecil" href="{{ route('guru.materi.edit', [$course->id, $material->id]) }}">Edit</a>
                        <form method="POST" action="{{ route('guru.materi.destroy', [$course->id, $material->id]) }}" style="display:inline" onsubmit="return confirm('Hapus materi ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-outline btn-kecil" style="border-color:#e53935;color:#e53935">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="color:#999">Belum ada materi. Tambahkan materi pertama untuk mapel ini.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
