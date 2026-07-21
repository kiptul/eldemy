@extends('admin.layout')

@section('judul', 'Dashboard Admin')

@section('konten')
    @php
        $roleClass = [
            'admin' => 'chip-pink',
            'instruktur' => 'chip-blue',
            'instructor' => 'chip-blue',
            'guru' => 'chip-teal',
            'siswa' => 'chip-orange',
            'peserta' => 'chip-abu',
            'student' => 'chip-abu',
        ];
        $roleLabel = [
            'admin' => 'Admin',
            'instruktur' => 'Instruktur',
            'instructor' => 'Instruktur',
            'guru' => 'Guru',
            'siswa' => 'Siswa',
            'peserta' => 'Peserta',
            'student' => 'Peserta',
        ];
        $kartu = [
            ['Siswa', $stats['siswa'], 'Akun sekolah'],
            ['Guru', $stats['guru'], 'Pengajar LMS'],
            ['Instruktur', $stats['instruktur'], 'Kreator kursus'],
            ['Peserta', $stats['peserta'], 'Akun marketplace'],
            ['Kelas', $stats['kelas'], 'Rombel aktif'],
            ['Mapel', $stats['mapel'], 'Mapel per kelas'],
            ['Kursus', $stats['kursus'], 'Marketplace'],
            ['Transaksi', $stats['transaksi'], 'Pembelian sukses'],
        ];
    @endphp

    <div class="admin-head">
        <div class="admin-title">
            <h1>Dashboard Admin</h1>
            <div class="admin-meta">{{ now()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</div>
        </div>
    </div>

    <div class="stat-grid">
        @foreach($kartu as $k)
            <div class="card stat-card">
                <div>
                    <div class="stat-label">{{ $k[0] }}</div>
                    <div class="stat-value">{{ number_format($k[1], 0, ',', '.') }}</div>
                </div>
                <div class="stat-note">{{ $k[2] }}</div>
            </div>
        @endforeach
    </div>

    <div class="dashboard-grid">
        <div class="card">
            <div class="panel-title">
                <h3>Kelas & Jumlah Siswa</h3>
                <a class="panel-link" href="{{ route('admin.master.kelas') }}">Kelola kelas</a>
            </div>
            <table class="compact-table">
                <thead>
                    <tr><th>Kelas</th><th>Jurusan</th><th>Siswa</th></tr>
                </thead>
                <tbody>
                    @forelse($kelasRingkas as $k)
                        <tr>
                            <td style="font-weight:700;">{{ $k->nama }}</td>
                            <td>{{ $k->jurusan?->nama ?? '-' }}</td>
                            <td><span class="chip chip-pink">{{ $k->siswa_count }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="color:#999;">Belum ada kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="panel-title">
                <h3>User Terbaru</h3>
                <a class="panel-link" href="{{ route('admin.users.index') }}">Lihat user</a>
            </div>
            <table class="compact-table">
                <thead>
                    <tr><th>Nama</th><th>Role</th></tr>
                </thead>
                <tbody>
                    @forelse($userBaru as $u)
                        <tr>
                            <td>
                                <div style="font-weight:700;">{{ $u->name }}</div>
                                <div style="font-size:12px;color:#9c8792;">{{ $u->email ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="chip role-pill {{ $roleClass[$u->role] ?? 'chip-abu' }}">{{ $roleLabel[$u->role] ?? $u->role }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="color:#999;">Belum ada user.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="wide-grid">
        <div class="card">
            <div class="panel-title">
                <h3>Mapel Aktif Terbaru</h3>
                <a class="panel-link" href="{{ route('admin.pengampu.index') }}">Kelola mapel</a>
            </div>
            <table class="compact-table">
                <thead>
                    <tr><th>Mapel</th><th>Kelas</th><th>Guru</th><th>Konten</th></tr>
                </thead>
                <tbody>
                    @forelse($mapelAktif as $m)
                        <tr>
                            <td style="font-weight:700;">{{ $m->mapel?->nama ?? $m->title }}</td>
                            <td>{{ $m->kelas?->nama ?? '-' }}</td>
                            <td>{{ $m->guru?->name ?? '-' }}</td>
                            <td style="font-size:12.5px;color:#9c8792;">{{ $m->materials_count }} materi · {{ $m->tugas_count }} tugas · {{ $m->quizzes_count }} kuis</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="color:#999;">Belum ada mapel aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="panel-title">
                <h3>Transaksi Terbaru</h3>
                <a class="panel-link" href="{{ route('admin.kursus.index') }}">Kelola kursus</a>
            </div>
            <table class="compact-table">
                <thead>
                    <tr><th>Pembeli</th><th>Kursus</th><th>Nominal</th></tr>
                </thead>
                <tbody>
                    @forelse($transaksiTerbaru as $t)
                        <tr>
                            <td>
                                <div style="font-weight:700;">{{ $t->user?->name ?? '-' }}</div>
                                <div style="font-size:12px;color:#9c8792;">{{ $t->payment_type ?? $t->status }}</div>
                            </td>
                            <td>{{ $t->course?->title ?? '-' }}</td>
                            <td style="font-weight:800;color:var(--pink-deep);">Rp{{ number_format($t->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="color:#999;">Belum ada transaksi sukses.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
