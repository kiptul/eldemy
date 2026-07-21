@extends('admin.layout')

@section('judul', 'Import Siswa')

@section('konten')
    <h1>Import Siswa</h1>
    <p class="sub">Tambahkan banyak siswa sekaligus dari file CSV — cukup upload, cek preview, konfirmasi.</p>

    @if($errors->any())<div class="flash flash-err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif

    <div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start;">
        {{-- Upload --}}
        <div>
            <div class="card">
                <h3 style="font-family:'Outfit',sans-serif;margin-bottom:6px;">Upload CSV</h3>
                <form method="POST" action="{{ route('admin.import.siswa.preview') }}" enctype="multipart/form-data">
                    @csrf
                    <label>File CSV (maks 2 MB, 1000 siswa)</label>
                    <input type="file" name="file" accept=".csv,text/csv" required
                           style="width:100%;border:1px dashed #F06292;border-radius:10px;padding:14px 12px;font:inherit;font-size:13.5px;background:#fdf0f5;">
                    <div style="margin-top:16px;display:flex;gap:10px;">
                        <button class="btn" type="submit">Cek &amp; Preview</button>
                        <a class="btn-outline" href="{{ route('admin.import.siswa.template') }}">Unduh Template</a>
                    </div>
                </form>
            </div>

            <div class="card" style="margin-top:14px;font-size:13.5px;line-height:1.7;">
                <h3 style="font-family:'Outfit',sans-serif;margin-bottom:8px;">Format kolom</h3>
                <div><span class="chip chip-pink">nama</span> nama lengkap siswa</div>
                <div><span class="chip chip-pink">nis</span> unik, jadi username login</div>
                <div><span class="chip chip-pink">tanggal_lahir</span> dd-mm-yyyy, mis. 05-01-2010</div>
                <div><span class="chip chip-pink">kelas</span> harus sama persis dgn nama kelas</div>
                <div style="margin-top:10px;color:#999;">Sandi bawaan = tanggal lahir <b>ddmmyyyy</b> (mis. 05012010). Siswa diminta ganti sandi saat login pertama.</div>
                <div style="margin-top:10px;">
                    <b>Kelas tersedia:</b>
                    @forelse($kelasList as $k)<span class="chip chip-abu" style="margin:2px 2px 0 0;">{{ $k->nama }}</span>@empty <span style="color:#e53935;">belum ada — bikin dulu di Master Data</span>@endforelse
                </div>
            </div>
        </div>

        {{-- Preview --}}
        <div class="card" style="padding:6px 18px 18px;">
            @isset($preview)
                @php $bermasalah = collect($preview)->filter(fn ($r) => count($r['masalah']) > 0)->count(); @endphp
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 0 4px;flex-wrap:wrap;">
                    <div style="font-size:14px;">
                        <span class="chip chip-teal">{{ $jumlahValid }} siap diimport</span>
                        @if($bermasalah > 0)<span class="chip chip-orange">{{ $bermasalah }} bermasalah (dilewati)</span>@endif
                    </div>
                    @if($token)
                        <form method="POST" action="{{ route('admin.import.siswa.simpan') }}" onsubmit="return confirm('Import {{ $jumlahValid }} siswa sekarang?')">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            <button class="btn" type="submit">Import {{ $jumlahValid }} Siswa</button>
                        </form>
                    @endif
                </div>
                <table>
                    <thead><tr><th>Baris</th><th>Nama</th><th>NIS</th><th>Tgl Lahir</th><th>Kelas</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach($preview as $r)
                            <tr @if(count($r['masalah']))style="background:#fff8f0;"@endif>
                                <td style="color:#999;">{{ $r['no'] }}</td>
                                <td style="font-weight:600;">{{ $r['nama'] ?: '—' }}</td>
                                <td>{{ $r['nis'] ?: '—' }}</td>
                                <td>{{ $r['tanggal_lahir'] ?: '—' }}</td>
                                <td>{{ $r['kelas'] ?: '—' }}</td>
                                <td>
                                    @if(count($r['masalah']))
                                        <span class="chip chip-orange">{{ implode('; ', $r['masalah']) }}</span>
                                    @else
                                        <span class="chip chip-teal">OK</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div style="text-align:center;color:#999;padding:60px 20px;">
                    <div style="font-size:40px;margin-bottom:10px;">📄</div>
                    Upload file CSV dulu — hasil pengecekan per baris bakal muncul di sini.<br>
                    Nggak ada data yang masuk sebelum kamu tekan konfirmasi.
                </div>
            @endisset
        </div>
    </div>
@endsection
