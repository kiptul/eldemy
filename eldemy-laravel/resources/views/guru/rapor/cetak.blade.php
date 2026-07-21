<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rapor — {{ $siswa->name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: {{ $pdf ? "'DejaVu Sans', sans-serif" : "'Segoe UI', Arial, sans-serif" }};
            color: #1a1a1a;
            font-size: 12px;
            background: {{ $pdf ? '#fff' : '#f2f0ea' }};
        }
        .lembar {
            max-width: 800px;
            margin: {{ $pdf ? '0' : '24px auto' }};
            background: #fff;
            padding: 40px 48px;
            {{ $pdf ? '' : 'box-shadow: 0 4px 24px rgba(0,0,0,.08); border-radius: 8px;' }}
        }
        .kop { text-align: center; border-bottom: 3px double #1a1a1a; padding-bottom: 14px; margin-bottom: 20px; }
        .kop h1 { font-size: 20px; letter-spacing: 2px; }
        .kop p { font-size: 11px; color: #444; margin-top: 3px; }
        .judul-dok { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 18px; }
        table.identitas { width: 100%; margin-bottom: 18px; font-size: 12px; }
        table.identitas td { padding: 3px 0; vertical-align: top; }
        table.identitas td.label { width: 130px; color: #555; }
        table.identitas td.titik { width: 12px; }
        table.nilai { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.nilai th, table.nilai td { border: 1px solid #999; padding: 7px 9px; font-size: 11.5px; }
        table.nilai th { background: #f3f3f3; text-transform: uppercase; font-size: 10.5px; letter-spacing: .4px; }
        table.nilai td.angka, table.nilai th.angka { text-align: center; }
        .tuntas { color: #1b7a4b; font-weight: bold; }
        .belum { color: #b3261e; font-weight: bold; }
        table.ringkasan { width: 45%; border-collapse: collapse; margin-bottom: 24px; }
        table.ringkasan td { border: 1px solid #999; padding: 6px 9px; font-size: 11.5px; }
        table.ringkasan td:last-child { text-align: center; font-weight: bold; }
        .catatan { border: 1px solid #999; padding: 10px 12px; min-height: 56px; margin-bottom: 28px; font-size: 11.5px; }
        .catatan b { display: block; margin-bottom: 4px; font-size: 10.5px; text-transform: uppercase; color: #555; }
        table.ttd { width: 100%; margin-top: 10px; font-size: 11.5px; text-align: center; }
        table.ttd td { padding-top: 6px; }
        .ttd .ruang { height: 64px; }
        .aksi {
            max-width: 800px; margin: 16px auto; display: flex; gap: 10px; justify-content: flex-end;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .aksi a, .aksi button {
            border: 0; border-radius: 8px; padding: 10px 18px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none;
        }
        .aksi .utama { background: linear-gradient(135deg, #F06292, #c92f6b); color: #fff; }
        .aksi .biasa { background: #fff; color: #c92f6b; border: 1.5px solid #F06292; }
        @media print {
            body { background: #fff; }
            .lembar { box-shadow: none; border-radius: 0; margin: 0; max-width: none; }
            .aksi { display: none; }
        }
    </style>
</head>
<body>

@unless($pdf)
    <div class="aksi">
        <a class="biasa" href="{{ route('guru.rapor.kelas', $kelas->id) }}">&larr; Kembali</a>
        <button class="biasa" onclick="window.print()">Cetak</button>
        <a class="utama" href="{{ route('guru.rapor.pdf', [$kelas->id, $siswa->id]) }}">Unduh PDF</a>
    </div>
@endunless

<div class="lembar">
    <div class="kop">
        <h1>ELDEMY</h1>
        <p>Laporan Hasil Belajar Peserta Didik — Platform Pembelajaran Digital</p>
    </div>

    <div class="judul-dok">Rapor Hasil Belajar</div>

    <table class="identitas">
        <tr>
            <td class="label">Nama Peserta Didik</td><td class="titik">:</td>
            <td><b>{{ $siswa->name }}</b></td>
            <td class="label">Kelas</td><td class="titik">:</td>
            <td><b>{{ $kelas->nama }}</b>@if($kelas->jurusan) — {{ $kelas->jurusan->nama }}@endif</td>
        </tr>
        <tr>
            <td class="label">NIS</td><td class="titik">:</td>
            <td>{{ $siswa->nis }}</td>
            <td class="label">Tahun Ajaran</td><td class="titik">:</td>
            <td>{{ $tahunAjaran?->nama ?? '-' }} — Semester {{ $tahunAjaran?->semester ?? '-' }}</td>
        </tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th style="width:26px;">No</th>
                <th>Mata Pelajaran</th>
                <th class="angka" style="width:44px;">KKM</th>
                <th class="angka" style="width:56px;">Tugas</th>
                <th class="angka" style="width:56px;">Kuis</th>
                <th class="angka" style="width:56px;">Nilai Akhir</th>
                <th class="angka" style="width:60px;">Predikat</th>
                <th class="angka" style="width:80px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hasil['baris'] as $i => $b)
                <tr>
                    <td class="angka">{{ $i + 1 }}</td>
                    <td>{{ $b->mapel }}</td>
                    <td class="angka">{{ $b->kkm }}</td>
                    <td class="angka">{{ $b->rata_tugas ?? '-' }}</td>
                    <td class="angka">{{ $b->rata_kuis ?? '-' }}</td>
                    <td class="angka"><b>{{ $b->nilai ?? '-' }}</b></td>
                    <td class="angka">{{ $b->predikat }}</td>
                    <td class="angka">
                        @if($b->nilai === null) - @elseif($b->tuntas) <span class="tuntas">Tuntas</span> @else <span class="belum">Belum Tuntas</span> @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;">Belum ada mata pelajaran untuk kelas ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="ringkasan">
        <tr><td>Rata-rata Nilai Akhir</td><td>{{ $hasil['rata_rata'] ?? '-' }}</td></tr>
        <tr><td>Mapel Tuntas</td><td>{{ $hasil['jumlah_tuntas'] }} / {{ $hasil['jumlah_mapel'] }}</td></tr>
    </table>

    <div class="catatan">
        <b>Catatan Wali Kelas</b>
        @php $rata = $hasil['rata_rata']; @endphp
        @if($rata === null)
            Belum ada nilai yang dapat dilaporkan pada periode ini.
        @elseif($rata >= 90)
            Prestasi sangat baik. Pertahankan semangat belajar dan terus kembangkan potensimu!
        @elseif($rata >= 80)
            Prestasi baik. Tingkatkan konsistensi belajar untuk hasil yang lebih maksimal.
        @elseif($rata >= 70)
            Prestasi cukup. Perbanyak latihan dan jangan ragu bertanya kepada guru.
        @else
            Perlu bimbingan lebih. Mari susun rencana belajar bersama wali kelas dan orang tua.
        @endif
    </div>

    <table class="ttd">
        <tr>
            <td style="width:33%;">Orang Tua/Wali</td>
            <td style="width:33%;"></td>
            <td style="width:33%;">Wali Kelas</td>
        </tr>
        <tr><td class="ruang"></td><td></td><td class="ruang"></td></tr>
        <tr>
            <td>( .............................. )</td>
            <td></td>
            <td>( {{ $kelas->waliKelas?->name ?? '..............................' }} )</td>
        </tr>
    </table>
</div>

</body>
</html>
