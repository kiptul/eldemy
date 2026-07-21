<?php

namespace App\Http\Controllers\Api;

use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    public function buy(Request $request, $course_id)
    {
        $user = $request->user();

        // Endpoint ini hanya untuk kursus GRATIS — kursus berbayar wajib
        // lewat /checkout (iPaymu). Tanpa cek ini, pembayaran bisa di-bypass.
        $course = Course::kursus()->findOrFail($course_id);
        if ((int) $course->base_price > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kursus ini berbayar. Silakan lakukan pembayaran melalui checkout.'
            ], 403);
        }

        DB::transaction(function () use ($user, $course_id) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $alreadyBought = Purchase::where('user_id', $user->id)
                ->where('course_id', $course_id)
                ->paid()
                ->exists();

            abort_if($alreadyBought, 409, 'Anda sudah memiliki kursus ini.');

            Purchase::create([
                'user_id' => $user->id,
                'course_id' => $course_id,
                'order_id' => 'FREE-' . strtoupper((string) Str::ulid()),
                'amount' => 0,
                'status' => PurchaseStatus::Paid->value,
                'payment_type' => 'free'
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Pembelian berhasil! Selamat belajar.'
        ]);
    }
}
