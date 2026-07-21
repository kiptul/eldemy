@extends('guru.layout')

@section('judul', ($tugas ? 'Edit' : 'Buat') . ' Tugas')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('guru.dashboard') }}">Dashboard</a> / <a href="{{ route('guru.tugas.index', $course->id) }}">Tugas</a> / {{ $tugas ? 'Edit' : 'Buat' }}</div>
    <h1>{{ $tugas ? 'Edit Tugas' : 'Buat Tugas Baru' }}</h1>
    <p class="sub">{{ $course->mapel?->nama ?? $course->title }} · Kelas {{ $course->kelas?->nama }}</p>

    <div class="card" style="max-width:640px">
        <form method="POST" action="{{ $tugas ? route('guru.tugas.update', [$course->id, $tugas->id]) : route('guru.tugas.store', $course->id) }}">
            @csrf
            @if($tugas) @method('PUT') @endif

            <label>Judul tugas</label>
            <input type="text" name="judul" value="{{ old('judul', $tugas?->judul) }}" required>
            @error('judul')<div class="err">{{ $message }}</div>@enderror

            <label>Deskripsi / instruksi</label>
            <textarea name="deskripsi" rows="5">{{ old('deskripsi', $tugas?->deskripsi) }}</textarea>

            <label>Jenis pengumpulan siswa</label>
            @php $tipe = old('tipe', $tugas?->tipe ?? 'File'); @endphp
            <select name="tipe" required>
                <option value="File" {{ $tipe === 'File' ? 'selected' : '' }}>File upload</option>
                <option value="Teks" {{ $tipe === 'Teks' ? 'selected' : '' }}>Jawaban teks</option>
                <option value="Link" {{ $tipe === 'Link' ? 'selected' : '' }}>Link</option>
                <option value="Bebas" {{ $tipe === 'Bebas' ? 'selected' : '' }}>Bebas pilih</option>
            </select>
            @error('tipe')<div class="err">{{ $message }}</div>@enderror

            <label>Tenggat (deadline yang dilihat siswa)</label>
            <input type="datetime-local" name="tenggat" value="{{ old('tenggat', $tugas?->tenggat?->format('Y-m-d\TH:i')) }}">
            @error('tenggat')<div class="err">{{ $message }}</div>@enderror

            <label>Buka pengumpulan (kosongkan = langsung terbuka)</label>
            <input type="datetime-local" name="buka_pengumpulan" value="{{ old('buka_pengumpulan', $tugas?->buka_pengumpulan?->format('Y-m-d\TH:i')) }}">

            <label>Tutup pengumpulan (kosongkan = tanpa batas)</label>
            <input type="datetime-local" name="tutup_pengumpulan" value="{{ old('tutup_pengumpulan', $tugas?->tutup_pengumpulan?->format('Y-m-d\TH:i')) }}">
            @error('tutup_pengumpulan')<div class="err">{{ $message }}</div>@enderror

            <div style="margin-top:22px;display:flex;gap:10px">
                <button class="btn" type="submit">{{ $tugas ? 'Simpan Perubahan' : 'Buat Tugas' }}</button>
                <a class="btn-outline" style="padding:10px 18px" href="{{ route('guru.tugas.index', $course->id) }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
