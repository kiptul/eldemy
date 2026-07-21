<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private function issueToken(User $user): string
    {
        $minutes = max(1, (int) config('sanctum.expiration', 1440));

        return $user->createToken(
            'eldemy-mobile',
            ['*'],
            now()->addMinutes($minutes)
        )->plainTextToken;
    }

    /**
     * Login siswa pakai NIS + password (default = tanggal lahir ddmmyyyy).
     */
    public function login(Request $request)
    {
        $request->validate([
            'nis' => 'required|string',
            'password' => 'required',
        ]);

        $user = User::where('nis', $request->nis)
            ->where('role', User::ROLE_SISWA)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'NIS atau kata sandi salah!',
            ], 401);
        }

        $token = $this->issueToken($user);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => $user->load('kelas.jurusan'),
            'must_change_password' => (bool) $user->must_change_password,
            'token' => $token,
        ]);
    }

    /**
     * Login peserta marketplace dengan email + password.
     * Siswa login lewat /login (NIS).
     */
    public function loginEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)
            ->where('role', User::ROLE_PESERTA)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi salah!',
            ], 401);
        }

        $token = $this->issueToken($user);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => $user,
            'token' => $token,
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => User::ROLE_PESERTA,
        ]);

        $token = $this->issueToken($user);

        // Welcome notification
        Notification::send(
            $user->id,
            'system',
            'Selamat Datang di Eldemy! 👋',
            'Hai ' . $user->name . '! Selamat bergabung di platform Eldemy. Mulai jelajahi kursus-kursus menarik dan tingkatkan kemampuan Anda.',
            []
        );

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil! Selamat datang di Eldemy.',
            'data' => $user,
            'token' => $token
        ]);
    }

    public function user(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()
        ]);
    }

    public function updateNickname(Request $request)
    {
        $request->validate([
            'nickname' => 'required|string|max:50'
        ]);

        $user = $request->user();
        $user->nickname = $request->nickname;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Nama panggilan berhasil disimpan!',
            'data' => $user
        ]);
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'nickname' => 'nullable|string|max:50',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:4096'
        ]);

        $user = $request->user();

        if ($request->has('name') && !empty($request->name)) {
            $user->name = $request->name;
        }

        if ($request->has('nickname')) {
            $user->nickname = $request->nickname;
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $filename = time() . '_' . Str::slug($user->name ?? 'user') . '.' . $file->getClientOriginalExtension();
            
            // Simpan LANGSUNG ke folder public agar bisa diakses web secara langsung
            $uploadDir = public_path('uploads/avatars');
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $file->move($uploadDir, $filename);
            
            // Simpan path relatif di database
            $user->avatar_url = 'uploads/avatars/' . $filename;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui!',
            'data' => $user->fresh()
        ]);
    }

    public function getAvatar($filename)
    {
        abort_unless($filename === basename($filename), 404);

        // Cek di folder public terlebih dahulu (metode baru)
        $publicPath = public_path('uploads/avatars/' . $filename);
        if (file_exists($publicPath)) {
            return response()->file($publicPath);
        }

        // Fallback: cek di storage lama
        $storagePath = storage_path('app/public/avatars/' . $filename);
        if (file_exists($storagePath)) {
            return response()->file($storagePath);
        }

        abort(404);
    }

    public function googleLogin(Request $request)
    {
        $request->validate([
            'access_token' => 'required_without:id_token|string|nullable',
            'id_token' => 'required_without:access_token|string|nullable',
        ]);

        $allowedAudiences = array_values(array_filter([
            config('services.google.client_id'),
            config('services.google.android_client_id'),
        ]));

        if ($allowedAudiences === []) {
            Log::error('Google login ditolak karena client ID belum dikonfigurasi.');

            return response()->json([
                'success' => false,
                'message' => 'Login Google belum tersedia.',
            ], 503);
        }

        try {
            if ($request->filled('id_token')) {
                $tokenResponse = Http::timeout(15)
                    ->get('https://oauth2.googleapis.com/tokeninfo', [
                        'id_token' => $request->id_token
                    ]);
            } else {
                $tokenResponse = Http::timeout(15)
                    ->get('https://oauth2.googleapis.com/tokeninfo', [
                        'access_token' => $request->access_token,
                    ]);
            }

            if ($tokenResponse->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token Google tidak valid atau kedaluwarsa.',
                ], 401);
            }

            $tokenInfo = $tokenResponse->json();
            $audience = (string) ($tokenInfo['aud'] ?? $tokenInfo['issued_to'] ?? '');

            if (!in_array($audience, $allowedAudiences, true)) {
                Log::warning('Google login ditolak karena audience tidak dikenal.', [
                    'audience' => $audience,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Token Google bukan untuk aplikasi Eldemy.',
                ], 401);
            }

            if ($request->filled('id_token')) {
                $googleUser = $tokenInfo;
            } else {
                $profileResponse = Http::timeout(15)
                    ->get('https://www.googleapis.com/oauth2/v3/userinfo', [
                        'access_token' => $request->access_token
                    ]);

                if ($profileResponse->failed()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Profil Google tidak dapat diverifikasi.',
                    ], 401);
                }

                $googleUser = $profileResponse->json();
            }

            $isVerified = filter_var(
                $googleUser['email_verified'] ?? $tokenInfo['email_verified'] ?? false,
                FILTER_VALIDATE_BOOL
            );

            if (empty($googleUser['email']) || !$isVerified) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email Google belum terverifikasi.',
                ], 401);
            }

            $user = User::where('email', $googleUser['email'])->first();

            if ($user && !$user->isPeserta()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun ini menggunakan jalur masuk khusus sesuai perannya.',
                ], 403);
            }

            if ($user) {
                $currentRawAvatar = $user->getRawOriginal('avatar_url');
                $newAvatar = $currentRawAvatar;
                if (!$currentRawAvatar || str_starts_with($currentRawAvatar, 'http')) {
                    $newAvatar = $googleUser['picture'] ?? $currentRawAvatar;
                }

                $user->google_id = $googleUser['sub'] ?? null;
                $user->avatar_url = $newAvatar;
                $user->save();
                $user = $user->fresh();
            } else {
                $user = User::create([
                    'name' => $googleUser['name'] ?? 'Siswa Eldemy',
                    'email' => $googleUser['email'],
                    'password' => Hash::make(Str::random(24)),
                    'google_id' => $googleUser['sub'] ?? null,
                    'avatar_url' => $googleUser['picture'] ?? null,
                    'role' => User::ROLE_PESERTA,
                ]);
            }

            $token = $this->issueToken($user);

            return response()->json([
                'success' => true,
                'message' => 'Login Google berhasil',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $user->fresh()
            ]);

        } catch (\Throwable $e) {
            Log::error('Google login gagal.', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Login Google gagal. Silakan coba lagi.',
            ], 502);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesi berhasil diakhiri.',
        ]);
    }

    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil dihapus.'
        ]);
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|string|min:8',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini salah.'
            ], 422);
        }

        $user->password = Hash::make($request->new_password);
        $user->must_change_password = false; // selesai ganti password default
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.'
        ]);
    }
}
