@extends('guru.layout')

@section('judul', 'Rapor ' . $kelas->nama)

@section('konten')
    <div class="breadcrumb"><a href="{{ route('guru.rapor.index') }}">Rapor</a> / {{ $kelas->nama }}</div>
    <h1>Rapor {{ $kelas->nama }}</h1>
    <p class="sub">{{ $kelas->jurusan?->nama ?? '' }} — {{ $siswa->count() }} siswa</p>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Nama</th>
                    <th>NIS</th>
                    <th style="width:220px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($siswa as $i => $s)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="font-weight:600;">{{ $s->name }}</td>
                        <td>{{ $s->nis }}</td>
                        <td>
                            <a class="btn-outline btn-kecil" href="{{ route('guru.rapor.cetak', [$kelas->id, $s->id]) }}">Lihat Rapor</a>
                            <a class="btn-outline btn-kecil" href="{{ route('guru.rapor.pdf', [$kelas->id, $s->id]) }}">Unduh PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada siswa di kelas ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
