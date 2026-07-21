<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\InstructorDashboardController;
use App\Http\Controllers\Web\CourseManagementController;
use App\Http\Controllers\Web\CourseMaterialController;
use App\Http\Controllers\Web\QuizManagementController;
use App\Http\Controllers\Web\ForgotPasswordController;
use App\Http\Controllers\Web\PublicThumbnailController;

use App\Http\Controllers\Web\LandingPageController;

Route::pattern('provider', 'google');

Route::get('/', [LandingPageController::class, 'index'])->name('landing');

// Fallback untuk shared hosting yang tidak mengizinkan public/storage symlink.
Route::get('/storage/thumbnails/{filename}', PublicThumbnailController::class)
    ->where('filename', '[A-Za-z0-9][A-Za-z0-9._-]*')
    ->name('public.thumbnail');

// Fallback umum: layani file publik lain (modul PDF, dsb.) langsung dari disk 'public'
// karena symlink public/storage tidak berfungsi di hosting ini.
Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);
    $disk = Storage::disk('public');
    abort_unless($disk->exists($path), 404);
    return $disk->response($path, null, [
        'Cache-Control' => 'public, max-age=31536000',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->where('path', '.*')->name('public.storage');

// Halaman Publik (tanpa login) — untuk verifikasi iPaymu
Route::get('/terms', function () {
    return view('public.terms');
})->name('terms');

Route::get('/refund-policy', function () {
    return view('public.refund-policy');
})->name('refund-policy');

Route::get('/faq', function () {
    return view('public.faq');
})->name('faq');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'doLogin'])->middleware('throttle:auth');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

Route::get('/auth/{provider}/redirect', [AuthController::class, 'redirectToProvider'])->name('social.redirect');
Route::get('/auth/{provider}/callback', [AuthController::class, 'handleProviderCallback'])->name('social.callback');

Route::middleware(['auth', \App\Http\Middleware\IsInstructor::class])->group(function () {

    Route::prefix('instructor')->group(function () {
        Route::get('/dashboard', [InstructorDashboardController::class, 'index'])->name('instructor.dashboard');
        Route::post('/set-username', [AuthController::class, 'setUsername'])->name('set.username');

        Route::get('/courses', [CourseManagementController::class, 'index'])->name('instructor.courses.index');
        Route::get('/courses/create', [CourseManagementController::class, 'create'])->name('instructor.courses.create');
        Route::post('/courses', [CourseManagementController::class, 'store'])->name('instructor.courses.store');
        Route::get('/courses/{id}/edit', [CourseManagementController::class, 'edit'])->name('instructor.courses.edit');
        Route::put('/courses/{id}', [CourseManagementController::class, 'update'])->name('instructor.courses.update');
        Route::delete('/courses/{id}', [CourseManagementController::class, 'destroy'])->name('instructor.courses.destroy');

        Route::get('/courses/{course_id}/materials', [CourseMaterialController::class, 'index'])->name('instructor.materials.index');
        Route::get('/courses/{course_id}/materials/create', [CourseMaterialController::class, 'create'])->name('instructor.materials.create');
        Route::post('/courses/{course_id}/materials', [CourseMaterialController::class, 'store'])->name('instructor.materials.store');
        Route::get('/courses/{course_id}/materials/{material_id}/edit', [CourseMaterialController::class, 'edit'])->name('instructor.materials.edit');
        Route::put('/courses/{course_id}/materials/{material_id}', [CourseMaterialController::class, 'update'])->name('instructor.materials.update');
        Route::delete('/courses/{course_id}/materials/{material_id}', [CourseMaterialController::class, 'destroy'])->name('instructor.materials.destroy');
        Route::delete('/courses/{course_id}/materials/{material_id}/module/{index}', [CourseMaterialController::class, 'deleteModule'])->name('instructor.materials.deleteModule');
        Route::delete('/courses/{course_id}/materials/{material_id}/video/{index}', [CourseMaterialController::class, 'deleteVideo'])->name('instructor.materials.deleteVideo');

        Route::get('/courses/{course_id}/materials/{material_id}/quiz', [QuizManagementController::class, 'index'])->name('instructor.quizzes.index');
        Route::post('/courses/{course_id}/materials/{material_id}/quiz', [QuizManagementController::class, 'storeOrUpdate'])->name('instructor.quizzes.store');
        Route::delete('/courses/{course_id}/materials/{material_id}/quiz', [QuizManagementController::class, 'destroy'])->name('instructor.quizzes.destroy');

        Route::get('/students', [\App\Http\Controllers\Web\InstructorStudentController::class, 'index'])->name('instructor.students.index');
    });

});


// ===== Web Admin =====
Route::middleware(['auth', \App\Http\Middleware\IsAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Web\AdminController::class, 'dashboard'])->name('dashboard');

    // Kelola User
    Route::get('/users', [\App\Http\Controllers\Web\AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [\App\Http\Controllers\Web\AdminUserController::class, 'create'])->name('users.create');
    Route::post('/users', [\App\Http\Controllers\Web\AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [\App\Http\Controllers\Web\AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [\App\Http\Controllers\Web\AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [\App\Http\Controllers\Web\AdminUserController::class, 'destroy'])->name('users.destroy');

    // Master Data
    $M = \App\Http\Controllers\Web\AdminMasterController::class;
    Route::get('/master', [$M, 'index'])->name('master.index');

    Route::get('/master/kelas', [$M, 'kelas'])->name('master.kelas');
    Route::post('/master/kelas', [$M, 'kelasSave'])->name('master.kelas.store');
    Route::put('/master/kelas/{id}', [$M, 'kelasSave'])->name('master.kelas.update');
    Route::delete('/master/kelas/{id}', [$M, 'kelasDestroy'])->name('master.kelas.destroy');

    Route::get('/master/mapel', [$M, 'mapel'])->name('master.mapel');
    Route::post('/master/mapel', [$M, 'mapelSave'])->name('master.mapel.store');
    Route::put('/master/mapel/{id}', [$M, 'mapelSave'])->name('master.mapel.update');
    Route::delete('/master/mapel/{id}', [$M, 'mapelDestroy'])->name('master.mapel.destroy');

    Route::get('/master/jurusan', [$M, 'jurusan'])->name('master.jurusan');
    Route::post('/master/jurusan', [$M, 'jurusanSave'])->name('master.jurusan.store');
    Route::put('/master/jurusan/{id}', [$M, 'jurusanSave'])->name('master.jurusan.update');
    Route::delete('/master/jurusan/{id}', [$M, 'jurusanDestroy'])->name('master.jurusan.destroy');

    Route::get('/master/tahun', [$M, 'tahun'])->name('master.tahun');
    Route::post('/master/tahun', [$M, 'tahunSave'])->name('master.tahun.store');
    Route::put('/master/tahun/{id}', [$M, 'tahunSave'])->name('master.tahun.update');
    Route::post('/master/tahun/{id}/aktif', [$M, 'tahunAktif'])->name('master.tahun.aktif');

    // Import Siswa CSV
    $I = \App\Http\Controllers\Web\AdminImportController::class;
    Route::get('/import-siswa', [$I, 'index'])->name('import.siswa');
    Route::get('/import-siswa/template', [$I, 'template'])->name('import.siswa.template');
    Route::post('/import-siswa/preview', [$I, 'preview'])->name('import.siswa.preview');
    Route::post('/import-siswa', [$I, 'simpan'])->name('import.siswa.simpan');

    // Guru Pengampu (mapel di kelas)
    $P = \App\Http\Controllers\Web\AdminPengampuController::class;
    Route::get('/pengampu', [$P, 'index'])->name('pengampu.index');
    Route::post('/pengampu', [$P, 'store'])->name('pengampu.store');
    Route::put('/pengampu/{id}/guru', [$P, 'gantiGuru'])->name('pengampu.ganti');
    Route::delete('/pengampu/{id}', [$P, 'destroy'])->name('pengampu.destroy');

    // Oversight kursus marketplace
    Route::get('/kursus', [\App\Http\Controllers\Web\AdminKursusController::class, 'index'])->name('kursus.index');
    Route::delete('/kursus/{id}', [\App\Http\Controllers\Web\AdminKursusController::class, 'destroy'])->name('kursus.destroy');

    // Laporan kepala sekolah
    Route::get('/laporan', [\App\Http\Controllers\Web\AdminLaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/kelas/{id}', [\App\Http\Controllers\Web\AdminLaporanController::class, 'kelas'])->name('laporan.kelas');
});

// ===== Web Guru (LMS) =====
Route::middleware(['auth', \App\Http\Middleware\IsGuru::class])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Web\GuruController::class, 'dashboard'])->name('dashboard');
    Route::get('/mapel/{course_id}/materi', [CourseMaterialController::class, 'index'])->name('materi.index');
    Route::get('/mapel/{course_id}/materi/create', [CourseMaterialController::class, 'create'])->name('materi.create');
    Route::post('/mapel/{course_id}/materi', [CourseMaterialController::class, 'store'])->name('materi.store');
    Route::get('/mapel/{course_id}/materi/{material_id}/edit', [CourseMaterialController::class, 'edit'])->name('materi.edit');
    Route::put('/mapel/{course_id}/materi/{material_id}', [CourseMaterialController::class, 'update'])->name('materi.update');
    Route::delete('/mapel/{course_id}/materi/{material_id}', [CourseMaterialController::class, 'destroy'])->name('materi.destroy');
    Route::get('/mapel/{course_id}/materi/{material_id}/kuis', [QuizManagementController::class, 'index'])->name('kuis.index');
    Route::post('/mapel/{course_id}/materi/{material_id}/kuis', [QuizManagementController::class, 'storeOrUpdate'])->name('kuis.store');
    Route::delete('/mapel/{course_id}/materi/{material_id}/kuis', [QuizManagementController::class, 'destroy'])->name('kuis.destroy');
    Route::get('/mapel/{course}/tugas', [\App\Http\Controllers\Web\GuruController::class, 'tugasIndex'])->name('tugas.index');
    Route::get('/mapel/{course}/tugas/create', [\App\Http\Controllers\Web\GuruController::class, 'tugasCreate'])->name('tugas.create');
    Route::post('/mapel/{course}/tugas', [\App\Http\Controllers\Web\GuruController::class, 'tugasStore'])->name('tugas.store');
    Route::get('/mapel/{course}/tugas/{tugas}/edit', [\App\Http\Controllers\Web\GuruController::class, 'tugasEdit'])->name('tugas.edit');
    Route::put('/mapel/{course}/tugas/{tugas}', [\App\Http\Controllers\Web\GuruController::class, 'tugasUpdate'])->name('tugas.update');
    Route::delete('/mapel/{course}/tugas/{tugas}', [\App\Http\Controllers\Web\GuruController::class, 'tugasDestroy'])->name('tugas.destroy');
    Route::get('/mapel/{course}/tugas/{tugas}/pengumpulan', [\App\Http\Controllers\Web\GuruController::class, 'pengumpulan'])->name('pengumpulan');
    Route::post('/pengumpulan/{pengumpulan}/nilai', [\App\Http\Controllers\Web\GuruController::class, 'simpanNilai'])->name('nilai');
    Route::get('/mapel/{course}/rekap', [\App\Http\Controllers\Web\GuruController::class, 'rekap'])->name('rekap');

    // Rapor
    Route::get('/rapor', [\App\Http\Controllers\Web\RaporController::class, 'index'])->name('rapor.index');
    Route::get('/rapor/kelas/{kelas}', [\App\Http\Controllers\Web\RaporController::class, 'kelas'])->name('rapor.kelas');
    Route::get('/rapor/kelas/{kelas}/siswa/{siswa}', [\App\Http\Controllers\Web\RaporController::class, 'cetak'])->name('rapor.cetak');
    Route::get('/rapor/kelas/{kelas}/siswa/{siswa}/pdf', [\App\Http\Controllers\Web\RaporController::class, 'pdf'])->name('rapor.pdf');
});
