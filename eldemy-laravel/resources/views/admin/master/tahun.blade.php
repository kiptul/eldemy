@extends('admin.layout')

@section('judul', 'Tahun Ajaran')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('admin.master.index') }}">Master Data</a> / Tahun Ajaran</div>
    <h1>Tahun Ajaran</h1>
    <p class="sub">Set tahun & semester aktif. Yang aktif dipakai di rapor & data sekolah.</p>

    @if($errors->any())<div class="flash flash-err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif

    <div style="display:grid;grid-template-columns:340px 1fr;gap:18px;align-items:start;">
        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:6px;">{{ $edit ? 'Edit' : 'Tambah' }} Tahun Ajaran</h3>
            <form method="POST" action="{{ $edit ? route('admin.master.tahun.update', $edit->id) : route('admin.master.tahun.store') }}">
                @csrf @if($edit)@method('PUT')@endif
                <label>Nama (Tahun)</label>
                <input type="text" name="nama" value="{{ old('nama', $edit->nama ?? '') }}" placeholder="misal: 2025/2026" required>
                <label>Semester</label>
                <select name="semester" required>
                    @foreach(['Ganjil','Genap'] as $s)<option value="{{ $s }}" @selected(old('semester', $edit->semester ?? 'Ganjil')==$s)>{{ $s }}</option>@endforeach
                </select>
                <label style="display:flex;align-items:center;gap:8px;margin-top:16px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" style="width:auto;" @checked(old('is_active', $edit->is_active ?? false))>
                    Jadikan tahun ajaran aktif
                </label>
                <div style="margin-top:20px;display:flex;gap:10px;">
                    <button class="btn" type="submit">{{ $edit ? 'Simpan' : 'Tambah' }}</button>
                    @if($edit)<a class="btn-outline" href="{{ route('admin.master.tahun') }}">Batal</a>@endif
                </div>
            </form>
        </div>

        <div class="card" style="padding:6px 18px 18px;">
            <table>
                <thead><tr><th>Tahun</th><th>Semester</th><th>Status</th><th style="width:170px;">Aksi</th></tr></thead>
                <tbody>
                    @forelse($items as $t)
                        <tr>
                            <td style="font-weight:600;">{{ $t->nama }}</td>
                            <td>{{ $t->semester }}</td>
                            <td>@if($t->is_active)<span class="chip chip-teal">Aktif</span>@else<span class="chip chip-abu">nonaktif</span>@endif</td>
                            <td>
                                @unless($t->is_active)
                                    <form method="POST" action="{{ route('admin.master.tahun.aktif', $t->id) }}" style="display:inline">
                                        @csrf<button class="btn-outline btn-kecil" style="cursor:pointer;">Set Aktif</button>
                                    </form>
                                @endunless
                                <a class="btn-outline btn-kecil" href="{{ route('admin.master.tahun', ['edit' => $t->id]) }}">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#999;text-align:center;padding:20px;">Belum ada tahun ajaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
