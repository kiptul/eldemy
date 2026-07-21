@extends('admin.layout')

@section('judul', 'Mapel per Kelas')

@section('konten')
    @php
        $itemsByKelas = $items->whereNotNull('kelas_id')->groupBy('kelas_id');
        $itemsTanpaKelas = $items->whereNull('kelas_id');
        $kelasTampil = $kelasId
            ? $kelasList->where('id', (int) $kelasId)
            : $kelasList;
    @endphp

    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap;">
        <div>
            <h1>Mapel per Kelas</h1>
            <p class="sub">Atur mapel yang aktif di setiap kelas, guru pengampunya, lalu lanjut kelola materi, tugas, dan rekap nilai.</p>
        </div>
        <form method="GET" action="{{ route('admin.pengampu.index') }}" style="display:flex;gap:10px;align-items:center;">
            <select name="kelas" onchange="this.form.submit()" style="min-width:220px;">
                <option value="">Semua kelas</option>
                @foreach($kelasList as $k)
                    <option value="{{ $k->id }}" {{ (int) $kelasId === (int) $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                @endforeach
            </select>
            @if($kelasId)
                <a class="btn-outline btn-kecil" href="{{ route('admin.pengampu.index') }}">Reset</a>
            @endif
        </form>
    </div>

    @if($errors->any())
        <div class="flash flash-err">
            @foreach($errors->all() as $e)
                <div>- {{ $e }}</div>
            @endforeach
        </div>
    @endif

    <div style="display:grid;grid-template-columns:minmax(280px,340px) 1fr;gap:18px;align-items:start;">
        <div class="card">
            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:6px;">Tambah Mapel ke Kelas</h3>
            <p style="font-size:13px;color:#999;line-height:1.5;">Satu mapel hanya boleh sekali di kelas yang sama. Satu guru hanya boleh pegang satu mapel, tapi boleh mengajar mapel itu di banyak kelas.</p>

            <form method="POST" action="{{ route('admin.pengampu.store') }}">
                @csrf

                <label>Kelas</label>
                <select name="kelas_id" required>
                    <option value="">Pilih kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" {{ (int) old('kelas_id', $kelasId) === (int) $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                    @endforeach
                </select>

                <label>Mata Pelajaran</label>
                <select name="mapel_id" required>
                    <option value="">Pilih mapel</option>
                    @foreach($mapelList as $m)
                        <option value="{{ $m->id }}" {{ (int) old('mapel_id') === (int) $m->id ? 'selected' : '' }}>{{ $m->nama }} ({{ $m->kelompok }})</option>
                    @endforeach
                </select>

                <label>Guru Pengampu</label>
                <select name="instructor_id" required>
                    <option value="">Pilih guru</option>
                    @foreach($guruList as $g)
                        @php $terkunci = $mapelGuru->get($g->id); @endphp
                        <option value="{{ $g->id }}" {{ (int) old('instructor_id') === (int) $g->id ? 'selected' : '' }}>
                            {{ $g->name }} - {{ $terkunci ? $terkunci->nama : 'belum ada mapel' }}
                        </option>
                    @endforeach
                </select>

                <div style="margin-top:20px;">
                    <button class="btn" type="submit">Tambah ke Kelas</button>
                </div>
            </form>
        </div>

        <div style="display:grid;gap:14px;">
            @forelse($kelasTampil as $kelas)
                @php
                    $mapelKelas = $itemsByKelas->get($kelas->id, collect());
                    $jumlahAktif = $mapelKelas->count();
                @endphp

                <section class="card" style="padding:0;overflow:hidden;">
                    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:16px 18px;border-bottom:1px solid #fdf0f5;">
                        <div>
                            <h3 style="font-family:'Outfit',sans-serif;margin-bottom:3px;">{{ $kelas->nama }}</h3>
                            <div style="font-size:13px;color:#999;">{{ $kelas->jurusan?->nama ?? 'Tanpa jurusan' }}</div>
                        </div>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <span class="chip chip-pink">{{ $jumlahAktif }} mapel aktif</span>
                            <a class="btn-outline btn-kecil" href="{{ route('admin.pengampu.index', ['kelas' => $kelas->id]) }}">Fokus</a>
                        </div>
                    </div>

                    @if($mapelKelas->isEmpty())
                        <div style="padding:18px;color:#999;">Belum ada mapel di kelas ini.</div>
                    @else
                        <div style="overflow-x:auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Mapel</th>
                                        <th>Guru</th>
                                        <th>Konten</th>
                                        <th style="width:260px;">Kelola</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($mapelKelas as $c)
                                        <tr>
                                            <td>
                                                <div style="font-weight:700;">{{ $c->mapel?->nama ?? $c->title }}</div>
                                                <div style="font-size:12px;color:#999;">{{ $c->mapel?->kelompok ?? $c->category }}</div>
                                            </td>
                                            <td>
                                                @if($edit && $edit->id === $c->id)
                                                    <form method="POST" action="{{ route('admin.pengampu.ganti', $c->id) }}" style="display:flex;gap:6px;align-items:center;">
                                                        @csrf @method('PUT')
                                                        <select name="instructor_id" required style="min-width:180px;">
                                                            @foreach($guruList as $g)
                                                                @php $terkunci = $mapelGuru->get($g->id); @endphp
                                                                <option value="{{ $g->id }}" {{ (int) $c->instructor_id === (int) $g->id ? 'selected' : '' }}>
                                                                    {{ $g->name }} - {{ $terkunci ? $terkunci->nama : 'belum ada mapel' }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                        <button class="btn btn-kecil" type="submit">Simpan</button>
                                                    </form>
                                                @else
                                                    {{ $c->guru?->name ?? '-' }}
                                                @endif
                                            </td>
                                            <td style="font-size:12.5px;color:#999;">
                                                {{ $c->materials_count }} materi · {{ $c->tugas_count }} tugas · {{ $c->quizzes_count }} kuis
                                            </td>
                                            <td>
                                                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                                    <a class="btn-outline btn-kecil" href="{{ route('instructor.materials.index', $c->id) }}">Materi</a>
                                                    <a class="btn-outline btn-kecil" href="{{ route('guru.tugas.index', $c->id) }}">Tugas</a>
                                                    <a class="btn-outline btn-kecil" href="{{ route('guru.rekap', $c->id) }}">Rekap</a>
                                                    @if($edit && $edit->id === $c->id)
                                                        <a class="btn-outline btn-kecil" href="{{ route('admin.pengampu.index', ['kelas' => $kelasId]) }}">Batal</a>
                                                    @else
                                                        <a class="btn-outline btn-kecil" href="{{ route('admin.pengampu.index', ['kelas' => $kelasId ?: $kelas->id, 'edit' => $c->id]) }}">Guru</a>
                                                        <form method="POST" action="{{ route('admin.pengampu.destroy', $c->id) }}" style="display:inline" onsubmit="return confirm('Hapus mapel {{ $c->title }} dari kelas ini?')">
                                                            @csrf @method('DELETE')
                                                            <button class="btn-danger btn-kecil" style="border:0;border-radius:10px;cursor:pointer;">Hapus</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @empty
                <div class="card" style="color:#999;">Belum ada kelas.</div>
            @endforelse

            @if($itemsTanpaKelas->isNotEmpty())
                <section class="card" style="padding:0;overflow:hidden;">
                    <div style="padding:16px 18px;border-bottom:1px solid #fdf0f5;">
                        <h3 style="font-family:'Outfit',sans-serif;margin-bottom:3px;">Data Mapel Belum Lengkap</h3>
                        <div style="font-size:13px;color:#999;">Ada {{ $itemsTanpaKelas->count() }} course mapel yang belum punya kelas. Ini perlu diberesin di MySQL atau dibuat ulang.</div>
                    </div>
                    <table>
                        <thead><tr><th>Judul</th><th>Mapel</th><th>Guru</th><th>Konten</th></tr></thead>
                        <tbody>
                            @foreach($itemsTanpaKelas as $c)
                                <tr>
                                    <td style="font-weight:700;">{{ $c->title }}</td>
                                    <td>{{ $c->mapel?->nama ?? '-' }}</td>
                                    <td>{{ $c->guru?->name ?? '-' }}</td>
                                    <td style="font-size:12.5px;color:#999;">{{ $c->materials_count }} materi · {{ $c->tugas_count }} tugas · {{ $c->quizzes_count }} kuis</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </div>
    </div>
@endsection
