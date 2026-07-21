<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CourseManagementController extends Controller
{
    private function authorizeMarketplaceAccess(): void
    {
        abort_unless(in_array(Auth::user()->role, [User::ROLE_INSTRUKTUR, User::ROLE_ADMIN], true), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeMarketplaceAccess();

        $query = Course::kursus()->withCount([
            'purchases' => function ($q) {
                $q->paid();
            }
        ])->milikPengelola();

        if ($request->has('search') && $request->search != '') {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $courses = $query->orderBy('created_at', 'desc')->get();

        return view('instructor.courses.index', compact('courses'));
    }

    public function create()
    {
        $this->authorizeMarketplaceAccess();

        return view('instructor.courses.create');
    }

    public function store(Request $request)
    {
        $this->authorizeMarketplaceAccess();

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'skill_level' => 'required|in:SD,SMP,SMA/SMK,UMUM',
            'category' => 'nullable|string|max:100',
            'base_price' => 'required|numeric|min:0',
            'thumbnail' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120'
        ]);
        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        Course::create([
            'tipe' => 'kursus',
            'instructor_id' => Auth::id(),
            'title' => $request->title,
            'description' => $request->description,
            'skill_level' => $request->skill_level ?? 'UMUM',
            'category' => $request->category ?? 'Umum',
            'base_price' => $request->base_price,
            'thumbnail' => $thumbnailPath,
        ]);

        return redirect()->route('instructor.courses.index')
            ->with('success', 'Kursus berhasil ditambahkan! Silakan klik "Edit Kursus" untuk menyusun kurikulum.');
    }

    public function edit($id)
    {
        $this->authorizeMarketplaceAccess();

        $course = Course::kursus()->where('id', $id)->milikPengelola()->firstOrFail();
        return view('instructor.courses.edit', compact('course'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeMarketplaceAccess();

        $course = Course::kursus()->where('id', $id)->milikPengelola()->firstOrFail();

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'skill_level' => 'required|in:SD,SMP,SMA/SMK,UMUM',
            'category' => 'nullable|string|max:100',
            'base_price' => 'required|numeric|min:0',
            'thumbnail' => 'nullable|mimes:jpeg,png,jpg,webp|max:5120'
        ]);

        $oldThumbnailPath = $course->getRawOriginal('thumbnail');
        $thumbnailPath = $oldThumbnailPath;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('thumbnails', 'public');

            if (!$thumbnailPath) {
                return back()
                    ->withInput()
                    ->withErrors(['thumbnail' => 'Gambar cover gagal disimpan. Silakan coba lagi.']);
            }
        }

        $course->update([
            'title' => $request->title,
            'description' => $request->description,
            'skill_level' => $request->skill_level ?? 'UMUM',
            'category' => $request->category ?? 'Umum',
            'base_price' => $request->base_price,
            'thumbnail' => $thumbnailPath,
        ]);

        if ($thumbnailPath !== $oldThumbnailPath && $this->isLocalThumbnail($oldThumbnailPath)) {
            Storage::disk('public')->delete($oldThumbnailPath);
        }

        return redirect()->route('instructor.courses.index')
            ->with('success', 'Info kursus berhasil diperbarui!');
    }

    private function isLocalThumbnail(?string $path): bool
    {
        return is_string($path)
            && str_starts_with($path, 'thumbnails/')
            && !str_contains($path, '..');
    }

    public function destroy($id)
    {
        $this->authorizeMarketplaceAccess();

        $course = Course::kursus()->where('id', $id)->milikPengelola()->firstOrFail();
        $course->delete();

        return redirect()->route('instructor.courses.index')
            ->with('success', 'Kursus berhasil dihapus!');
    }
}
