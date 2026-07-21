@extends('admin.layout')

@section('judul', 'Kelola User')

@section('konten')
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <h1>Kelola User</h1>
            <p class="sub">Buat & atur akun admin, instruktur, guru, siswa, dan peserta.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn">+ Tambah Akun</a>
    </div>

    {{-- Filter role --}}
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
        @php $tabs = ['' => 'Semua', 'admin' => 'Admin', 'instruktur' => 'Instruktur', 'guru' => 'Guru', 'siswa' => 'Siswa', 'peserta' => 'Peserta']; @endphp
        @foreach($tabs as $val => $lbl)
            <a href="{{ route('admin.users.index', array_filter(['role' => $val, 'q' => $q])) }}"
               class="{{ (string)$role === (string)$val ? 'btn btn-kecil' : 'btn-outline btn-kecil' }}">
                {{ $lbl }} @if($val !== '')<span style="opacity:.7">({{ $jumlah[$val] ?? 0 }})</span>@endif
            </a>
        @endforeach
    </div>

    {{-- Search --}}
    <form method="GET" style="margin-bottom:16px;display:flex;gap:8px;max-width:420px;">
        @if($role)<input type="hidden" name="role" value="{{ $role }}">@endif
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama / email / NIS...">
        <button class="btn">Cari</button>
    </form>

    <div class="card" style="padding:6px 18px 18px;">
        <table>
            <thead>
                <tr><th>Nama</th><th>Email / NIS</th><th>Role</th><th>Tanggung Jawab</th><th style="width:150px;">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td>
                            <div style="font-weight:700;">{{ $u->name }}</div>
                            @if($u->nip)
                                <div style="font-size:12px;color:#9c8792;">NIP: {{ $u->nip }}</div>
                            @endif
                        </td>
                        <td>{{ $u->email ?? ($u->nis ? 'NIS: '.$u->nis : '-') }}</td>
                        <td>
                            @php
                                $c = ['admin'=>'chip-pink','instruktur'=>'chip-blue','guru'=>'chip-teal','siswa'=>'chip-orange','peserta'=>'chip-abu'];
                                $label = ['admin'=>'Admin','instruktur'=>'Instruktur','guru'=>'Guru','siswa'=>'Siswa','peserta'=>'Peserta'];
                            @endphp
                            <span class="chip {{ $c[$u->role] ?? 'chip-abu' }}">{{ $label[$u->role] ?? $u->role }}</span>
                        </td>
                        <td style="min-width:280px;">
                            @if($u->role === 'guru')
                                @php
                                    $mapelGroup = $u->mapelDiampu->groupBy(fn ($course) => $course->mapel?->nama ?? $course->title);
                                @endphp
                                @forelse($mapelGroup as $namaMapel => $courses)
                                    <div style="margin-bottom:8px;">
                                        <div style="font-weight:800;color:var(--pink-deep);">{{ $namaMapel }}</div>
                                        <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:4px;">
                                            @foreach($courses->take(6) as $course)
                                                <span class="chip chip-teal">{{ $course->kelas?->nama ?? 'Tanpa kelas' }}</span>
                                            @endforeach
                                            @if($courses->count() > 6)
                                                <span class="chip chip-abu">+{{ $courses->count() - 6 }} kelas</span>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <span style="color:#999;">Belum pegang mapel</span>
                                @endforelse
                            @elseif($u->role === 'instruktur')
                                <span class="chip chip-blue">{{ $u->kursus_count }} kursus marketplace</span>
                            @elseif($u->role === 'siswa')
                                <span class="chip chip-orange">{{ $u->kelas?->nama ?? 'Belum masuk kelas' }}</span>
                            @else
                                <span style="color:#999;">-</span>
                            @endif
                        </td>
                        <td>
                            <a class="btn-outline btn-kecil" href="{{ route('admin.users.edit', $u->id) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.users.destroy', $u->id) }}" style="display:inline" onsubmit="return confirm('Hapus akun {{ $u->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-kecil" style="border:0;border-radius:10px;cursor:pointer;">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:#999;text-align:center;padding:24px;">Tidak ada user.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links('vendor.pagination.eldemy') }}
@endsection
