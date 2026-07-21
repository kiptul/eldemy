@extends('admin.layout')

@section('judul', $user->exists ? 'Edit Akun' : 'Tambah Akun')

@section('konten')
    <div class="breadcrumb"><a href="{{ route('admin.users.index') }}">Kelola User</a> / {{ $user->exists ? 'Edit' : 'Tambah' }}</div>
    <h1>{{ $user->exists ? 'Edit Akun' : 'Tambah Akun' }}</h1>
    <p class="sub">{{ $user->exists ? 'Perbarui data akun.' : 'Buat akun baru untuk admin, instruktur, guru, siswa, atau peserta.' }}</p>

    @if($errors->any() && !$errors->has('error'))
        <div class="flash flash-err">
            @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    <div class="card" style="max-width:560px;">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user->id) : route('admin.users.store') }}">
            @csrf
            @if($user->exists) @method('PUT') @endif

            <label>Peran (Role)</label>
            <select name="role" id="role" onchange="toggleFields()">
                @foreach($roles as $r)
                    @php $lbl = ['admin'=>'Admin','instruktur'=>'Instruktur (marketplace)','guru'=>'Guru (sekolah)','siswa'=>'Siswa','peserta'=>'Peserta']; @endphp
                    <option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ $lbl[$r] ?? $r }}</option>
                @endforeach
            </select>

            <label>Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required>

            <div id="f-email">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}">
            </div>

            <div id="f-nip">
                <label>NIP <span style="color:#aaa;font-weight:400;">(opsional)</span></label>
                <input type="text" name="nip" value="{{ old('nip', $user->nip) }}">
            </div>

            <div id="f-siswa">
                <label>NIS</label>
                <input type="text" name="nis" value="{{ old('nis', $user->nis) }}">

                <label>Kelas</label>
                <select name="kelas_id">
                    <option value="">— pilih kelas —</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" @selected(old('kelas_id', $user->kelas_id) == $k->id)>{{ $k->nama }} ({{ $k->jurusan?->kode }})</option>
                    @endforeach
                </select>

                <label>Tanggal Lahir <span style="color:#aaa;font-weight:400;">(jadi sandi awal siswa)</span></label>
                <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', optional($user->tanggal_lahir)->format('Y-m-d')) }}">
            </div>

            <label>Kata Sandi @if($user->exists)<span style="color:#aaa;font-weight:400;">(kosongkan kalau tidak diubah)</span>@endif</label>
            <input type="password" name="password" placeholder="Minimal 8 karakter" {{ $user->exists ? '' : 'required' }}>

            <div style="margin-top:22px;display:flex;gap:10px;">
                <button class="btn" type="submit">{{ $user->exists ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
                <a class="btn-outline" href="{{ route('admin.users.index') }}">Batal</a>
            </div>
        </form>
    </div>

    <script>
        function toggleFields() {
            const role = document.getElementById('role').value;
            const isSiswa = role === 'siswa';
            document.getElementById('f-siswa').style.display = isSiswa ? 'block' : 'none';
            document.getElementById('f-email').style.display = isSiswa ? 'none' : 'block';
            document.getElementById('f-nip').style.display = role === 'guru' ? 'block' : 'none';
        }
        toggleFields();
    </script>
@endsection
