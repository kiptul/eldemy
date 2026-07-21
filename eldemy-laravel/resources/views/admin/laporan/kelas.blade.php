@extends('admin.layout')

@section('judul', 'Laporan ' . $kelas->nama)

@section('konten')
    <div class="breadcrumb"><a href="{{ route('admin.laporan.index') }}">Laporan Sekolah</a> / {{ $kelas->nama }}</div>
    <h1>{{ $kelas->nama }}</h1>
    <p class="sub">{{ $kelas->jurusan?->nama ?? '' }} · Wali kelas: {{ $kelas->waliKelas?->name ?? '—' }} · {{ $siswa->count() }} siswa</p>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start;">
        {{-- Per siswa --}}
        <div class="card" style="padding:6px 18px 18px;">
            <h3 style="font-family:'Outfit',sans-serif;padding:14px 0 6px;">Per Siswa</h3>
            <table>
                <thead><tr><th>Siswa</th><th>NIS</th><th>Rata-rata</th><th>Tuntas</th></tr></thead>
                <tbody>
                    @forelse($siswa as $s)
                        <tr>
                            <td style="font-weight:600;">{{ $s->siswa->name }}</td>
                            <td style="color:#999;">{{ $s->siswa->nis }}</td>
                            <td>
                                @if($s->rata_rata !== null)
                                    <span class="chip {{ $s->rata_rata >= 80 ? 'chip-teal' : ($s->rata_rata >= 70 ? 'chip-orange' : 'chip-pink') }}">{{ $s->rata_rata }}</span>
                                @else
                                    <span style="color:#999;">—</span>
                                @endif
                            </td>
                            <td style="font-size:13px;">{{ $s->jumlah_tuntas }} / {{ $s->jumlah_dinilai }} mapel dinilai</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#999;text-align:center;padding:20px;">Belum ada siswa di kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Per mapel --}}
        <div class="card" style="padding:6px 18px 18px;">
            <h3 style="font-family:'Outfit',sans-serif;padding:14px 0 6px;">Per Mapel</h3>
            <table>
                <thead><tr><th>Mapel</th><th>Guru</th><th>KKM</th><th>Rata-rata</th><th>Tuntas</th></tr></thead>
                <tbody>
                    @forelse($rekapMapel as $m)
                        <tr>
                            <td style="font-weight:600;">{{ $m->mapel }}</td>
                            <td style="font-size:13px;">{{ $m->guru }}</td>
                            <td style="color:#999;">{{ $m->kkm }}</td>
                            <td><span class="chip {{ $m->rata >= 80 ? 'chip-teal' : ($m->rata >= $m->kkm ? 'chip-orange' : 'chip-pink') }}">{{ $m->rata }}</span></td>
                            <td style="font-size:13px;">{{ $m->tuntas }} / {{ $m->dinilai }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="color:#999;text-align:center;padding:20px;">Belum ada nilai masuk di kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
