@extends('admin.layout')

@section('judul', 'Kelola Jurusan')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('admin.master.index') }}">Master Data</a> / Jurusan</div>
    <h1>Kelola Jurusan</h1>
    <p class="sub">Jurusan/program (IPA, IPS, dll).</p>

    @if($errors->any())<div class="flash flash-err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif

    <div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start;">
        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:6px;">{{ $edit ? 'Edit Jurusan' : 'Tambah Jurusan' }}</h3>
            <form method="POST" action="{{ $edit ? route('admin.master.jurusan.update', $edit->id) : route('admin.master.jurusan.store') }}">
                @csrf @if($edit)@method('PUT')@endif
                <label>Nama Jurusan</label>
                <input type="text" name="nama" value="{{ old('nama', $edit->nama ?? '') }}" placeholder="misal: Ilmu Pengetahuan Alam" required>
                <label>Kode</label>
                <input type="text" name="kode" value="{{ old('kode', $edit->kode ?? '') }}" placeholder="misal: IPA" required>
                <label>Jenjang <span style="color:#aaa;font-weight:400;">(opsional)</span></label>
                <input type="text" name="jenjang" value="{{ old('jenjang', $edit->jenjang ?? 'SMA') }}" placeholder="SMA / SMK">
                <div style="margin-top:20px;display:flex;gap:10px;">
                    <button class="btn" type="submit">{{ $edit ? 'Simpan' : 'Tambah' }}</button>
                    @if($edit)<a class="btn-outline" href="{{ route('admin.master.jurusan') }}">Batal</a>@endif
                </div>
            </form>
        </div>

        <div class="card" style="padding:6px 18px 18px;">
            <table>
                <thead><tr><th>Jurusan</th><th>Kode</th><th>Jenjang</th><th style="width:120px;">Aksi</th></tr></thead>
                <tbody>
                    @forelse($items as $j)
                        <tr>
                            <td style="font-weight:600;">{{ $j->nama }}</td>
                            <td><span class="chip chip-pink">{{ $j->kode }}</span></td>
                            <td>{{ $j->jenjang ?? '-' }}</td>
                            <td>
                                <a class="btn-outline btn-kecil" href="{{ route('admin.master.jurusan', ['edit' => $j->id]) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.master.jurusan.destroy', $j->id) }}" style="display:inline" onsubmit="return confirm('Hapus jurusan {{ $j->nama }}?')">
                                    @csrf @method('DELETE')<button class="btn-danger btn-kecil" style="border:0;border-radius:10px;cursor:pointer;">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#999;text-align:center;padding:20px;">Belum ada jurusan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
