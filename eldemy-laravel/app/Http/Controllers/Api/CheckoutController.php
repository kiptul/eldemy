<?php

namespace App\Http\Controllers\Api;

use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Notification;
use App\Models\Purchase;
use App\Models\User;
use App\Services\IpaymuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function __construct(private readonly IpaymuService $ipaymu)
    {
    }

    public function process(Request $request)
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
        ]);

        $user = $request->user();
        $course = Course::kursus()->findOrFail($validated['course_id']);
        $price = (int) $course->base_price;

        if ($price > 0 && $price < 1000) {
            return response()->json([
                'success' => false,
                'message' => 'Harga kursus berbayar minimal Rp1.000.',
            ], 422);
        }

        $purchase = DB::transaction(function () use ($user, $course, $price) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $previousPurchases = Purchase::query()
                ->where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->lockForUpdate()
                ->get();

            if ($previousPurchases->contains(fn (Purchase $item) => $item->isPaid())) {
                abort(409, 'Anda sudah memiliki akses ke kursus ini.');
            }

            Purchase::query()
                ->where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->where('status', PurchaseStatus::Pending->value)
                ->update(['status' => PurchaseStatus::Cancelled->value]);

            return Purchase::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'order_id' => 'ELDEMY-'.strtoupper((string) Str::ulid()),
                'amount' => $price,
                'status' => $price === 0
                    ? PurchaseStatus::Paid->value
                    : PurchaseStatus::Pending->value,
                'payment_type' => $price === 0 ? 'free' : null,
            ]);
        });

        if ($price === 0) {
            Notification::send(
                $user->id,
                'purchase',
                'Pendaftaran berhasil',
                'Kursus "'.$course->title.'" sudah dapat dipelajari.',
                ['course_id' => $course->id, 'order_id' => $purchase->order_id]
            );

            return response()->json([
                'success' => true,
                'message' => 'Kursus gratis berhasil ditambahkan.',
                'payment_url' => null,
                'session_id' => null,
                'order_id' => $purchase->order_id,
                'status' => PurchaseStatus::Paid->value,
            ]);
        }

        try {
            $payment = $this->ipaymu->createPayment($course, $user, $purchase);
            $purchase->update(['snap_token' => $payment['session_id']]);

            return response()->json([
                'success' => true,
                'message' => 'Halaman pembayaran berhasil dibuat.',
                'payment_url' => $payment['payment_url'],
                'session_id' => $payment['session_id'],
                'order_id' => $purchase->order_id,
                'status' => PurchaseStatus::Pending->value,
            ]);
        } catch (\Throwable $e) {
            $purchase->update(['status' => PurchaseStatus::Failed->value]);
            Log::error('Pembuatan transaksi iPaymu gagal.', [
                'order_id' => $purchase->order_id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Pembayaran belum dapat dibuat. Silakan coba lagi.',
                'order_id' => $purchase->order_id,
            ], 502);
        }
    }

    public function checkStatus(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
        ]);

        $purchase = Purchase::query()
            ->where('user_id', $request->user()->id)
            ->where('order_id', $validated['order_id'])
            ->first();

        if (!$purchase) {
            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'status' => $purchase->isPaid() ? PurchaseStatus::Paid->value : $purchase->status,
            'order_id' => $purchase->order_id,
        ]);
    }
}
