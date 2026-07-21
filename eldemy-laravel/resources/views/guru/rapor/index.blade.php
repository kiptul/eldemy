@extends('guru.layout')

@section('judul', 'Rapor')

@section('konten')
    <h1>Rapor Siswa</h1>
    <p class="sub">Pilih kelas untuk melihat dan mencetak rapor siswa.</p>

    <div class="grid">
        @forelse($daftarKelas as $kelas)
            <a href="{{ route('guru.rapor.kelas', $kelas->id) }}" class="card" style="margin:0">
                <div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:18px;">{{ $kelas->nama }}</div>
                <div style="color:#999;font-size:13px;margin-top:4px;">
                    {{ $kelas->jurusan?->nama ?? 'Tanpa jurusan' }}
                </div>
                <span class="chip chip-pink" style="margin-top:10px;">{{ $kelas->siswa_count }} siswa</span>
            </a>
        @empty
            <div class="card">Belum ada kelas terdaftar.</div>
        @endforelse
    </div>
@endsection
