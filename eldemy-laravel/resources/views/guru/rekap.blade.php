@extends('guru.layout')

@section('judul', 'Rekap Nilai')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('guru.dashboard') }}">Dashboard</a> / Rekap Nilai</div>
    <h1>Rekap Nilai — {{ $course->mapel?->nama ?? $course->title }}</h1>
    <p class="sub">Kelas {{ $course->kelas?->nama }} · rata-rata tugas &amp; kuis per siswa.</p>

    <div class="card">
        <table>
            <tr><th>#</th><th>Siswa</th><th>NIS</th><th>Tugas Dinilai</th><th>Rata-rata Tugas</th><th>Rata-rata Kuis</th></tr>
            @foreach($rekap as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td style="font-weight:600">{{ $r->siswa->name }}</td>
                    <td>{{ $r->siswa->nis }}</td>
                    <td>{{ $r->tugas_dinilai }}/{{ $r->total_tugas }}</td>
                    <td>
                        @if($r->rata_tugas !== null)
                            <span class="chip {{ $r->rata_tugas >= 70 ? 'chip-teal' : 'chip-orange' }}">{{ $r->rata_tugas }}</span>
                        @else <span class="chip chip-abu">-</span> @endif
                    </td>
                    <td>
                        @if($r->rata_kuis !== null)
                            <span class="chip {{ $r->rata_kuis >= 70 ? 'chip-teal' : 'chip-orange' }}">{{ $r->rata_kuis }}</span>
                        @else <span class="chip chip-abu">-</span> @endif
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
