@extends('admin.layout')

@section('judul', 'Master Data')

@section('konten')
    <h1>Master Data Sekolah</h1>
    <p class="sub">Atur kelas, mapel, jurusan, dan tahun ajaran — tanpa nyentuh database.</p>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
        @php
            $menu = [
                ['Kelas', $ringkas['kelas'], '🏫', 'admin.master.kelas', 'Rombel + wali kelas (bisa paralel)'],
                ['Mapel', $ringkas['mapel'], '📚', 'admin.master.mapel', 'Mata pelajaran + KKM'],
                ['Jurusan', $ringkas['jurusan'], '🎯', 'admin.master.jurusan', 'IPA, IPS, dll'],
                ['Tahun Ajaran', $ringkas['tahun'], '📅', 'admin.master.tahun', 'Set tahun & semester aktif'],
            ];
        @endphp
        @foreach($menu as $m)
            <a href="{{ route($m[3]) }}" class="card" style="display:block;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:44px;height:44px;border-radius:12px;background:#fce4ec;display:flex;align-items:center;justify-content:center;font-size:22px;">{{ $m[2] }}</div>
                    <div>
                        <div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:18px;">{{ $m[0] }}</div>
                        <div style="font-size:12px;color:#999;">{{ $m[1] }} data</div>
                    </div>
                </div>
                <div style="font-size:12.5px;color:#888;margin-top:12px;">{{ $m[4] }}</div>
            </a>
        @endforeach
    </div>
@endsection
