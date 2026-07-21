@extends('admin.layout')

@section('judul', 'Kelola Kelas')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('admin.master.index') }}">Master Data</a> / Kelas</div>
    <h1>Kelola Kelas</h1>
    <p class="sub">Rombel + wali kelas. Bisa bikin paralel (X IPA 1, X IPA 2, dst).</p>

    @if($errors->any())<div class="flash flash-err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif

    <div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start;">
        {{-- Form --}}
        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:6px;">{{ $edit ? 'Edit Kelas' : 'Tambah Kelas' }}</h3>
            <form method="POST" action="{{ $edit ? route('admin.master.kelas.update', $edit->id) : route('admin.master.kelas.store') }}">
                @csrf @if($edit)@method('PUT')@endif
                <label>Nama Kelas</label>
                <input type="text" name="nama" value="{{ old('nama', $edit->nama ?? '') }}" placeholder="misal: X IPA 1" required>

                <label>Tingkat</label>
                <select name="tingkat" required>
                    @foreach([10,11,12] as $t)<option value="{{ $t }}" @selected(old('tingkat', $edit->tingkat ?? '')==$t)>Kelas {{ $t }}</option>@endforeach
                </select>

                <label>Jurusan</label>
                <select name="jurusan_id" required>
                    <option value="">— pilih —</option>
                    @foreach($jurusan as $j)<option value="{{ $j->id }}" @selected(old('jurusan_id', $edit->jurusan_id ?? '')==$j->id)>{{ $j->nama }}</option>@endforeach
                </select>

                <label>Tahun Ajaran</label>
                <select name="tahun_ajaran_id">
                    <option value="">— pilih —</option>
                    @foreach($tahun as $ta)<option value="{{ $ta->id }}" @selected(old('tahun_ajaran_id', $edit->tahun_ajaran_id ?? '')==$ta->id)>{{ $ta->nama }} {{ $ta->semester }} @if($ta->is_active)(aktif)@endif</option>@endforeach
                </select>

                <label>Wali Kelas</label>
                <select name="wali_kelas_id">
                    <option value="">— pilih guru —</option>
                    @foreach($guru as $g)<option value="{{ $g->id }}" @selected(old('wali_kelas_id', $edit->wali_kelas_id ?? '')==$g->id)>{{ $g->name }}</option>@endforeach
                </select>

                <div style="margin-top:20px;display:flex;gap:10px;">
                    <button class="btn" type="submit">{{ $edit ? 'Simpan' : 'Tambah' }}</button>
                    @if($edit)<a class="btn-outline" href="{{ route('admin.master.kelas') }}">Batal</a>@endif
                </div>
            </form>
        </div>

        {{-- List --}}
        <div class="card" style="padding:6px 18px 18px;">
            <table>
                <thead><tr><th>Kelas</th><th>Jurusan</th><th>Wali Kelas</th><th>Siswa</th><th style="width:120px;">Aksi</th></tr></thead>
                <tbody>
                    @forelse($items as $k)
                        <tr>
                            <td style="font-weight:600;">{{ $k->nama }}</td>
                            <td>{{ $k->jurusan?->nama ?? '-' }}</td>
                            <td>{{ $k->waliKelas?->name ?? '—' }}</td>
                            <td><span class="chip chip-pink">{{ $k->siswa_count }}</span></td>
                            <td>
                                <a class="btn-outline btn-kecil" href="{{ route('admin.master.kelas', ['edit' => $k->id]) }}">Edit</a>
                                <form method="POST" action="{{ route('admin.master.kelas.destroy', $k->id) }}" style="display:inline" onsubmit="return confirm('Hapus kelas {{ $k->nama }}?')">
                                    @csrf @method('DELETE')<button class="btn-danger btn-kecil" style="border:0;border-radius:10px;cursor:pointer;">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="color:#999;text-align:center;padding:20px;">Belum ada kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
