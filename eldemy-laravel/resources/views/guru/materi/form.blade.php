@extends('guru.layout')

@section('judul', ($material ? 'Edit' : 'Tambah') . ' Materi')

@section('konten')
    @php
        $content = $material ? (json_decode($material->content, true) ?: []) : [];
        $videos = $content['videos'] ?? [];
        $modules = $content['modules'] ?? [];
        $videoUrl = old('video_urls.0', $videos[0]['url'] ?? ($content['video_url'] ?? ''));
        $videoTitle = old('video_titles.0', $videos[0]['title'] ?? 'Video Pembelajaran');
    @endphp

    <div class="breadcrumb"><a href="{{ route('guru.dashboard') }}">Dashboard</a> / <a href="{{ route('guru.materi.index', $course->id) }}">Materi</a> / {{ $material ? 'Edit' : 'Tambah' }}</div>
    <h1>{{ $material ? 'Edit Materi' : 'Tambah Materi' }}</h1>
    <p class="sub">{{ $course->mapel?->nama ?? $course->title }} · Kelas {{ $course->kelas?->nama ?? '-' }}</p>

    <div class="card" style="max-width:720px">
        <form method="POST" action="{{ $material ? route('guru.materi.update', [$course->id, $material->id]) : route('guru.materi.store', $course->id) }}" enctype="multipart/form-data">
            @csrf
            @if($material)
                @method('PUT')
            @endif

            <label>Judul materi</label>
            <input type="text" name="title" value="{{ old('title', $material?->title) }}" required>
            @error('title')<div class="err">{{ $message }}</div>@enderror

            <label>Deskripsi</label>
            <textarea name="description" rows="4">{{ old('description', $content['description'] ?? '') }}</textarea>

            <label>Judul video</label>
            <input type="text" name="{{ $material ? 'video_titles[]' : 'video_title' }}" value="{{ $videoTitle }}">

            <label>URL video</label>
            <input type="url" name="{{ $material ? 'video_urls[]' : 'video_url' }}" value="{{ $videoUrl }}" placeholder="https://youtube.com/...">
            @error('video_url')<div class="err">{{ $message }}</div>@enderror
            @error('video_urls.0')<div class="err">{{ $message }}</div>@enderror

            @if($material && count($modules))
                <label>Modul tersimpan</label>
                <div style="display:grid;gap:8px">
                    @foreach($modules as $i => $module)
                        <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;border:1px solid var(--line);border-radius:8px;padding:10px 12px;">
                            <span>{{ $module['title'] ?? 'Modul ' . ($i + 1) }}</span>
                            <span style="color:var(--muted);font-size:12px;">PDF</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <label>Upload modul PDF</label>
            <input type="file" name="pdf_file[]" accept="application/pdf" multiple>
            @error('pdf_file.*')<div class="err">{{ $message }}</div>@enderror

            <div style="margin-top:22px;display:flex;gap:10px;flex-wrap:wrap">
                <button class="btn" type="submit">{{ $material ? 'Simpan Perubahan' : 'Tambah Materi' }}</button>
                <a class="btn-outline" href="{{ route('guru.materi.index', $course->id) }}">Batal</a>
            </div>
        </form>
    </div>
@endsection
