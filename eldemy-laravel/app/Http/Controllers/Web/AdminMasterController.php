<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\Request;

class AdminMasterController extends Controller
{
    public function index()
    {
        $ringkas = [
            'kelas' => Kelas::count(),
            'mapel' => Mapel::count(),
            'jurusan' => Jurusan::count(),
            'tahun' => TahunAjaran::count(),
        ];
        return view('admin.master.index', compact('ringkas'));
    }

    // ================= KELAS =================
    public function kelas(Request $request)
    {
        $edit = $request->get('edit') ? Kelas::find($request->get('edit')) : null;
        $items = Kelas::with(['jurusan', 'waliKelas'])->withCount('siswa')->orderBy('tingkat')->orderBy('nama')->get();
        $jurusan = Jurusan::orderBy('nama')->get();
        $tahun = TahunAjaran::orderByDesc('is_active')->get();
        $guru = User::whereIn('role', ['guru', 'admin'])->orderBy('name')->get();
        return view('admin.master.kelas', compact('items', 'edit', 'jurusan', 'tahun', 'guru'));
    }

    public function kelasSave(Request $request, $id = null)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'tingkat' => 'required|integer|min:1|max:12',
            'jurusan_id' => 'required|exists:jurusan,id',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajaran,id',
            'wali_kelas_id' => 'nullable|exists:users,id',
        ]);
        $id ? Kelas::findOrFail($id)->update($data) : Kelas::create($data);
        return redirect()->route('admin.master.kelas')->with('sukses', 'Kelas tersimpan.');
    }

    public function kelasDestroy($id)
    {
        $k = Kelas::withCount('siswa')->findOrFail($id);
        if ($k->siswa_count > 0) {
            return back()->with('error', "Kelas {$k->nama} masih punya {$k->siswa_count} siswa — pindahkan dulu.");
        }
        $k->courses()->delete(); // hapus mapel-di-kelas terkait
        $k->delete();
        return back()->with('sukses', 'Kelas dihapus.');
    }

    // ================= MAPEL =================
    public function mapel(Request $request)
    {
        $edit = $request->get('edit') ? Mapel::find($request->get('edit')) : null;
        $items = Mapel::orderBy('nama')->get();
        return view('admin.master.mapel', compact('items', 'edit'));
    }

    public function mapelSave(Request $request, $id = null)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'kode' => 'nullable|string|max:20',
            'kelompok' => 'required|in:Umum,Kejuruan,Pilihan,Muatan Lokal',
            'kkm' => 'required|integer|min:0|max:100',
        ]);
        $id ? Mapel::findOrFail($id)->update($data) : Mapel::create($data);
        return redirect()->route('admin.master.mapel')->with('sukses', 'Mapel tersimpan.');
    }

    public function mapelDestroy($id)
    {
        Mapel::findOrFail($id)->delete();
        return back()->with('sukses', 'Mapel dihapus.');
    }

    // ================= JURUSAN =================
    public function jurusan(Request $request)
    {
        $edit = $request->get('edit') ? Jurusan::find($request->get('edit')) : null;
        $items = Jurusan::orderBy('nama')->get();
        return view('admin.master.jurusan', compact('items', 'edit'));
    }

    public function jurusanSave(Request $request, $id = null)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'kode' => 'required|string|max:20',
            'jenjang' => 'nullable|string|max:20',
        ]);
        $id ? Jurusan::findOrFail($id)->update($data) : Jurusan::create($data);
        return redirect()->route('admin.master.jurusan')->with('sukses', 'Jurusan tersimpan.');
    }

    public function jurusanDestroy($id)
    {
        Jurusan::findOrFail($id)->delete();
        return back()->with('sukses', 'Jurusan dihapus.');
    }

    // ================= TAHUN AJARAN =================
    public function tahun(Request $request)
    {
        $edit = $request->get('edit') ? TahunAjaran::find($request->get('edit')) : null;
        $items = TahunAjaran::orderByDesc('is_active')->orderByDesc('nama')->get();
        return view('admin.master.tahun', compact('items', 'edit'));
    }

    public function tahunSave(Request $request, $id = null)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:20',
            'semester' => 'required|in:Ganjil,Genap',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        if ($data['is_active']) {
            TahunAjaran::query()->update(['is_active' => false]); // cuma 1 yang aktif
        }
        $id ? TahunAjaran::findOrFail($id)->update($data) : TahunAjaran::create($data);
        return redirect()->route('admin.master.tahun')->with('sukses', 'Tahun ajaran tersimpan.');
    }

    public function tahunAktif($id)
    {
        TahunAjaran::query()->update(['is_active' => false]);
        TahunAjaran::findOrFail($id)->update(['is_active' => true]);
        return back()->with('sukses', 'Tahun ajaran aktif diperbarui.');
    }
}
