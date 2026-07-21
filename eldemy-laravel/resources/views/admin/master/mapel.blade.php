@extends('admin.layout')

@section('judul', 'Kelola Mapel')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('admin.master.index') }}">Master Data</a> / Mapel</div>
    <h1>Kelola Mapel</h1>
    <p class="sub">Mata pelajaran + KKM (batas nilai tuntas). KKM dipakai di rapor.</p>

    @if($errors->any())<div class="flash flash-err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif

    <div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start;">
        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:6px;">{{ $edit ? 'Edit Mapel' : 'Tambah Mapel' }}</h3>
            <form method="POST" action="{{ $edit ? route('admin.master.mapel.update', $edit->id) : route('admin.master.mapel.store') }}">
                @csrf @if($edit)@method('PUT')@endif
                <label>Nama Mapel</label>
                <input type="text" name="nama" value="{{ old('nama', $edit->nama ?? '') }}" placeholder="misal: Matematika Wajib" required>

                <label>Kode <span style="color:#aaa;font-weight:400;">(opsional)</span></label>
                <input type="text" name="kode" value="{{ old('kode', $edit->kode ?? '') }}" placeholder="misal: MTKW">

                <label>Kelompok</label>
                <select name="kelompok" required>
                    @foreach(['Umum','Pilihan','Kejuruan','Muatan Lokal'] as $g)<option value="{{ $g }}" @selected(old('kelompok', $edit->kelompok ?? 'Umum')==$g)>{{ $g }}</option>@endforeach
                </select>

                <label>KKM (0-100)</label>
                <input type="number" name="kkm" value="{{ old('kkm', $edit->kkm ?? 75) }}" min="0" max="100" required>

                <div style="margin-top:20px;display:flex;gap:10px;">
                    <button class="btn" type="submit">{{ $edit ? 'Simpan' : 'Tambah' }}</button>
                    @if($edit)<a class="btn-outline" href="{{ route('admin.master.mapel') }}">Batal</a>@endif
                </div>
            </form>
        </div>

        <div class="card" style="padding:6px 18px 18px;">
            <table>
                <thead><tr><th>Mapel</th><th>Kode</th><th>Kelompok</th><th>KKM</th><th style="width:120px;">Aksi</th></tr></thead>
                <tbody>
                    @forelse($items as $m)
                        <tr>
                            <td style="font-weight:600;">{{ $m->nama }}</td>
                            <td>{{ $m->kode ?? '-' }}</td>
                            <td><span class="chip {{ $m->kelompok === 'Pilihan' ? 'chip-blue' : 'chip-abu' }}">{{ $m->kelompok }}</span></td>
                            <td><span class="chip chip-teal">{{ $m->kkm }}</span></td>
                            <td>
                                <a class="btn-outline btn-kecil" href="{{ route('admin.master.mapel', ['edit' => $m->id]) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.master.mapel.destroy', $m->id) }}" style="display:inline" onsubmit="return confirm('Hapus mapel {{ $m->nama }}?')">
                                    @csrf @method('DELETE')<button class="btn-danger btn-kecil" style="border:0;border-radius:10px;cursor:pointer;">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="color:#999;text-align:center;padding:20px;">Belum ada mapel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
