<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Import siswa massal dari CSV.
 * Alur: upload → preview (validasi per baris) → konfirmasi.
 * Password bawaan siswa = tanggal lahir ddmmyyyy, wajib diganti saat login pertama.
 */
class AdminImportController extends Controller
{
    public function index()
    {
        return view('admin.import.siswa', [
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
        ]);
    }

    public function template()
    {
        $isi = "nama,nis,tanggal_lahir,kelas\n"
            . "Budi Santoso,2026001,05-01-2010,X IPA 1\n"
            . "Siti Rahma,2026002,17-08-2010,X IPA 1\n";

        return response($isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-siswa.csv"',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:2048',
        ], [], ['file' => 'file CSV']);

        $baris = $this->parseCsv($request->file('file')->get());
        if (count($baris) === 0) {
            return back()->with('error', 'File kosong atau format tidak terbaca. Pakai template yang disediakan.');
        }
        if (count($baris) > 1000) {
            return back()->with('error', 'Maksimal 1000 siswa per file. Pecah file lalu import bertahap.');
        }

        $kelasMap = Kelas::all()->keyBy(fn ($k) => Str::lower(trim($k->nama)));
        $nisDb = User::whereNotNull('nis')->pluck('nis')->map(fn ($n) => (string) $n)->flip();
        $nisDiFile = [];

        $hasil = [];
        foreach ($baris as $i => $b) {
            $row = [
                'no' => $i + 2, // baris di file (setelah header)
                'nama' => $b['nama'] ?? '',
                'nis' => (string) ($b['nis'] ?? ''),
                'tanggal_lahir' => $b['tanggal_lahir'] ?? '',
                'kelas' => $b['kelas'] ?? '',
                'masalah' => [],
            ];

            if ($row['nama'] === '') {
                $row['masalah'][] = 'nama kosong';
            }
            if ($row['nis'] === '') {
                $row['masalah'][] = 'NIS kosong';
            } elseif (isset($nisDb[$row['nis']])) {
                $row['masalah'][] = 'NIS sudah terdaftar';
            } elseif (isset($nisDiFile[$row['nis']])) {
                $row['masalah'][] = 'NIS dobel di file (baris ' . $nisDiFile[$row['nis']] . ')';
            }
            $nisDiFile[$row['nis']] ??= $row['no'];

            $tgl = $this->parseTanggal($row['tanggal_lahir']);
            if (!$tgl) {
                $row['masalah'][] = 'tanggal lahir tidak valid (pakai dd-mm-yyyy)';
            } else {
                $row['tanggal_lahir_iso'] = $tgl->toDateString();
                $row['password_default'] = $tgl->format('dmY');
            }

            $kelas = $kelasMap->get(Str::lower(trim($row['kelas'])));
            if (!$kelas) {
                $row['masalah'][] = 'kelas tidak ditemukan';
            } else {
                $row['kelas_id'] = $kelas->id;
                $row['kelas'] = $kelas->nama;
            }

            $hasil[] = $row;
        }

        $valid = array_values(array_filter($hasil, fn ($r) => count($r['masalah']) === 0));

        $token = null;
        if (count($valid) > 0) {
            $token = Str::random(32);
            Storage::put("import-siswa/{$token}.json", json_encode($valid));
        }

        return view('admin.import.siswa', [
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->orderBy('nama')->get(),
            'preview' => $hasil,
            'jumlahValid' => count($valid),
            'token' => $token,
        ]);
    }

    public function simpan(Request $request)
    {
        $request->validate(['token' => 'required|string|size:32']);
        $path = 'import-siswa/' . $request->token . '.json';

        if (!Storage::exists($path)) {
            return redirect()->route('admin.import.siswa')->with('error', 'Sesi import kedaluwarsa. Upload ulang file-nya.');
        }

        $valid = json_decode(Storage::get($path), true) ?: [];
        Storage::delete($path);

        // Cek ulang NIS — jaga-jaga ada yang dibuat di sela preview & konfirmasi
        $nisDb = User::whereNotNull('nis')->pluck('nis')->map(fn ($n) => (string) $n)->flip();

        $dibuat = 0;
        $dilewati = 0;
        DB::transaction(function () use ($valid, $nisDb, &$dibuat, &$dilewati) {
            foreach ($valid as $r) {
                if (isset($nisDb[$r['nis']])) {
                    $dilewati++;
                    continue;
                }
                User::create([
                    'name' => $r['nama'],
                    'nis' => $r['nis'],
                    'tanggal_lahir' => $r['tanggal_lahir_iso'],
                    'kelas_id' => $r['kelas_id'],
                    'role' => 'siswa',
                    'password' => $r['password_default'], // auto-hash via cast
                    'must_change_password' => true,
                ]);
                $dibuat++;
            }
        });

        $pesan = "$dibuat siswa berhasil diimport. Sandi bawaan = tanggal lahir (ddmmyyyy), siswa wajib ganti sandi saat login pertama.";
        if ($dilewati > 0) {
            $pesan .= " $dilewati dilewati (NIS keburu terdaftar).";
        }

        return redirect()->route('admin.users.index', ['role' => 'siswa'])->with('sukses', $pesan);
    }

    /** Parse CSV jadi array asosiatif per header. Toleran BOM, pemisah koma/titik-koma. */
    private function parseCsv(string $isi): array
    {
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi); // buang BOM Excel
        $lines = preg_split('/\r\n|\r|\n/', trim($isi));
        if (count($lines) < 2) {
            return [];
        }

        $pemisah = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => Str::snake(Str::lower(trim($h))), str_getcsv($lines[0], $pemisah));

        // Terima variasi nama kolom umum
        $alias = ['nama_lengkap' => 'nama', 'tgl_lahir' => 'tanggal_lahir', 'nama_kelas' => 'kelas'];
        $header = array_map(fn ($h) => $alias[$h] ?? $h, $header);

        if (!in_array('nama', $header) || !in_array('nis', $header)) {
            return [];
        }

        $baris = [];
        foreach (array_slice($lines, 1) as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line, $pemisah);
            $row = [];
            foreach ($header as $i => $h) {
                $row[$h] = trim($cols[$i] ?? '');
            }
            $baris[] = $row;
        }

        return $baris;
    }

    /** Terima dd-mm-yyyy, dd/mm/yyyy, atau yyyy-mm-dd. */
    private function parseTanggal(string $s): ?Carbon
    {
        $s = trim($s);
        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d'] as $fmt) {
            try {
                $t = Carbon::createFromFormat($fmt, $s);
                if ($t && $t->format($fmt) === $s && $t->year >= 1990 && $t->year <= now()->year) {
                    return $t->startOfDay();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }
}
