@extends('admin.layout')

@section('judul', 'Laporan Sekolah')

@section('konten')
    <h1>Laporan Sekolah</h1>
    <p class="sub">Rekap ketuntasan nilai per kelas — rumus sama dengan rapor (60% tugas + 40% kuis, tuntas = ≥ KKM).</p>

    <div class="card" style="padding:6px 18px 18px;">
        <table>
            <thead><tr><th>Kelas</th><th>Jurusan</th><th>Siswa</th><th>Sudah Dinilai</th><th>Rata-rata Kelas</th><th>Ketuntasan</th><th></th></tr></thead>
            <tbody>
                @forelse($baris as $b)
                    <tr>
                        <td style="font-weight:600;">{{ $b->kelas->nama }}</td>
                        <td>{{ $b->kelas->jurusan?->nama ?? '—' }}</td>
                        <td>{{ $b->jumlah_siswa }}</td>
                        <td>{{ $b->jumlah_dinilai }} <span style="color:#999;">/ {{ $b->jumlah_siswa }}</span></td>
                        <td>
                            @if($b->rata_rata !== null)
                                <span class="chip {{ $b->rata_rata >= 80 ? 'chip-teal' : ($b->rata_rata >= 70 ? 'chip-orange' : 'chip-pink') }}">{{ $b->rata_rata }}</span>
                            @else
                                <span style="color:#999;">belum ada nilai</span>
                            @endif
                        </td>
                        <td>
                            @if($b->persen_tuntas !== null)
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div style="flex:0 0 90px;height:8px;background:#fdf0f5;border-radius:4px;overflow:hidden;"><div style="width:{{ $b->persen_tuntas }}%;height:100%;background:linear-gradient(135deg,var(--pink),var(--pink-deep));"></div></div>
                                    <span style="font-size:13px;font-weight:600;">{{ $b->persen_tuntas }}%</span>
                                </div>
                            @else
                                <span style="color:#999;">—</span>
                            @endif
                        </td>
                        <td><a class="btn-outline btn-kecil" href="{{ route('admin.laporan.kelas', $b->kelas->id) }}">Rincian</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="color:#999;text-align:center;padding:20px;">Belum ada kelas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
