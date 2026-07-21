<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    private array $roles = User::ROLES;

    public function index(Request $request)
    {
        $role = $request->get('role');
        $q = $request->get('q');

        $users = User::query()
            ->with([
                'kelas',
                'mapelDiampu' => fn ($q) => $q->tipeMapel()->with(['mapel', 'kelas'])->orderBy('mapel_id')->orderBy('kelas_id'),
            ])
            ->withCount([
                'mapelDiampu as mapel_diampu_count' => fn ($q) => $q->tipeMapel(),
                'courses as kursus_count' => fn ($q) => $q->kursus(),
            ])
            ->when($role, fn ($x) => $x->where('role', $role))
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('nis', 'like', "%$q%")))
            ->orderByRaw("FIELD(role,'admin','instruktur','guru','siswa','peserta')")
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $jumlah = User::selectRaw('role, COUNT(*) c')->groupBy('role')->pluck('c', 'role');

        return view('admin.users.index', compact('users', 'role', 'q', 'jumlah'));
    }

    public function create()
    {
        return view('admin.users.form', [
            'user' => new User(['role' => 'guru']),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->get(),
            'roles' => $this->roles,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['password'] = Hash::make($request->password);
        if (($data['role'] ?? null) === User::ROLE_SISWA) {
            $data['must_change_password'] = false;
        }
        User::create($data);

        return redirect()->route('admin.users.index')->with('sukses', 'Akun berhasil dibuat.');
    }

    public function edit($id)
    {
        return view('admin.users.form', [
            'user' => User::findOrFail($id),
            'kelasList' => Kelas::with('jurusan')->orderBy('tingkat')->get(),
            'roles' => $this->roles,
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $data = $this->validasi($request, $user->id);

        // Password opsional saat edit
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('sukses', 'Akun berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Nggak bisa menghapus akunmu sendiri.');
        }
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Nggak bisa menghapus admin terakhir.');
        }
        $user->delete();

        return back()->with('sukses', 'Akun dihapus.');
    }

    private function validasi(Request $request, ?int $ignoreId = null): array
    {
        $role = $request->input('role');
        $isSiswa = $role === User::ROLE_SISWA;

        $rules = [
            'name' => 'required|string|max:255',
            'role' => ['required', Rule::in($this->roles)],
            'email' => [$isSiswa ? 'nullable' : 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'nis' => [$isSiswa ? 'required' : 'nullable', 'string', 'max:50', Rule::unique('users', 'nis')->ignore($ignoreId)],
            'nip' => 'nullable|string|max:50',
            'kelas_id' => [$isSiswa ? 'required' : 'nullable', 'exists:kelas,id'],
            'tanggal_lahir' => 'nullable|date',
            'password' => ($ignoreId ? 'nullable' : 'required') . '|string|min:8',
        ];

        $data = $request->validate($rules);
        unset($data['password']); // password ditangani terpisah (hash)

        // Bersihkan field yang nggak relevan per role
        if (!$isSiswa) {
            $data['nis'] = null;
            $data['kelas_id'] = null;
            $data['tanggal_lahir'] = null;
        }

        return $data;
    }
}
