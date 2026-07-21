<?php

use App\Http\Controllers\Api\AiTutorController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CertificateController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseManagementController;
use App\Http\Controllers\Api\CourseMaterialController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\InstructorStudentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\QuizManagementController;
use App\Http\Controllers\Api\RaporSiswaController;
use App\Http\Controllers\Api\SiswaController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/login-email', [AuthController::class, 'loginEmail']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/auth/google', [AuthController::class, 'googleLogin']);
});

Route::get('/courses', [CourseController::class, 'index']);
Route::get('/courses/{id}', [CourseController::class, 'show']);
Route::get('/user/avatar/{filename}', [AuthController::class, 'getAvatar']);

Route::post('/ipaymu/callback', [WebhookController::class, 'handle'])
    ->middleware('throttle:payment-webhook');
Route::get('/ipaymu/return', [WebhookController::class, 'returnHandler'])
    ->middleware('throttle:30,1');
Route::get('/ipaymu/cancel', [WebhookController::class, 'cancelHandler'])
    ->middleware('throttle:30,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/user/nickname', [AuthController::class, 'updateNickname']);
    Route::post('/user/profile', [AuthController::class, 'updateProfile']);
    Route::put('/user/password', [AuthController::class, 'changePassword']);
    Route::delete('/user', [AuthController::class, 'deleteAccount']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

    // AI Tutor — rate limit & quota ditangani di dalam controller (per-user + global harian)
    Route::post('/ai-tutor/chat', [AiTutorController::class, 'chat']);

    Route::middleware('role:siswa')->group(function () {
        Route::get('/beranda', [SiswaController::class, 'beranda']);
        Route::get('/mapel-saya', [SiswaController::class, 'mapelSaya']);
        Route::get('/mapel/{id}', [SiswaController::class, 'detailMapel']);
        Route::get('/tugas/{id}', [SiswaController::class, 'detailTugas']);
        Route::post('/tugas/{id}/kumpul', [SiswaController::class, 'kumpulTugas']);
        Route::get('/kuis/{id}', [SiswaController::class, 'detailKuis']);
        Route::get('/nilai-saya', [SiswaController::class, 'nilaiSaya']);
        Route::get('/rapor-saya', [RaporSiswaController::class, 'show']);
        Route::get('/rapor-saya/pdf', [RaporSiswaController::class, 'pdf']);
    });

    Route::middleware('role:peserta,siswa')->group(function () {
        Route::post('/courses/{id}/buy', [PurchaseController::class, 'buy']);
        Route::post('/materials/{id}/complete', [ProgressController::class, 'markAsCompleted']);
        Route::get('/courses/{id}/progress', [ProgressController::class, 'checkProgress']);
        Route::get('/courses/{id}/quiz', [QuizController::class, 'show']);
        Route::post('/quizzes/{id}/submit', [QuizController::class, 'submit']);
        Route::post('/quizzes/{id}/check', [QuizController::class, 'checkAnswer']);
        Route::get('/materials/{id}/quiz', [QuizController::class, 'showByMaterial']);
        Route::get('/courses/{id}/certificate', [CertificateController::class, 'show']);
        Route::get('/courses/{id}/certificate/download', [CertificateController::class, 'downloadPdf']);
        Route::get('/my-courses', [HistoryController::class, 'myCourses']);
        Route::get('/history/last-learning', [HistoryController::class, 'lastLearning']);
    });

    Route::middleware('role:instruktur')->prefix('instructor')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/courses', [CourseManagementController::class, 'index']);
        Route::post('/courses', [CourseManagementController::class, 'store']);
        Route::put('/courses/{id}', [CourseManagementController::class, 'update']);
        Route::delete('/courses/{id}', [CourseManagementController::class, 'destroy']);
        Route::get('/courses/{course_id}/materials', [CourseMaterialController::class, 'index']);
        Route::post('/courses/{course_id}/materials', [CourseMaterialController::class, 'store']);
        Route::put('/courses/{course_id}/materials/{material_id}', [CourseMaterialController::class, 'update']);
        Route::delete('/courses/{course_id}/materials/{material_id}', [CourseMaterialController::class, 'destroy']);
        Route::get('/courses/{course_id}/quiz', [QuizManagementController::class, 'show']);
        Route::post('/courses/{course_id}/quiz', [QuizManagementController::class, 'storeOrUpdate']);
        Route::delete('/courses/{course_id}/quiz', [QuizManagementController::class, 'destroy']);
        Route::get('/students', [InstructorStudentController::class, 'index']);
        Route::get('/students/{student_id}/courses/{course_id}/progress', [InstructorStudentController::class, 'showProgress']);
    });

    Route::middleware(['role:peserta,siswa', 'throttle:payments'])->group(function () {
        Route::post('/checkout', [CheckoutController::class, 'process']);
        Route::post('/checkout/status', [CheckoutController::class, 'checkStatus']);
    });
});
