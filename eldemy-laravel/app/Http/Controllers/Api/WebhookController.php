<?php

namespace App\Http\Controllers\Api;

use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        $configuredToken = (string) config('ipaymu.callback_token');
        $providedToken = (string) $request->query('token');

        if ($configuredToken === '' || !hash_equals($configuredToken, $providedToken)) {
            Log::warning('Callback iPaymu ditolak karena token tidak valid.', [
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Callback tidak sah.'], 401);
        }

        $validated = $request->validate([
            'reference_id' => ['required', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'status_code' => ['nullable'],
            'via' => ['nullable', 'string', 'max:50'],
            'trx_id' => ['nullable', 'string', 'max:100'],
        ]);

        $statusCode = isset($validated['status_code']) ? (int) $validated['status_code'] : null;
        $status = strtolower((string) ($validated['status'] ?? ''));
        $isPaid = $statusCode === 1 || in_array($status, ['berhasil', 'paid', 'success'], true);
        $isExpired = $statusCode === -1 || in_array($status, ['expired', 'expire', 'gagal', 'failed'], true);

        $result = DB::transaction(function () use ($validated, $isPaid, $isExpired) {
            $purchase = Purchase::query()
                ->where('order_id', $validated['reference_id'])
                ->lockForUpdate()
                ->first();

            if (!$purchase) {
                return null;
            }

            $newlyPaid = false;
            if ($isPaid && !$purchase->isPaid()) {
                $purchase->update([
                    'status' => PurchaseStatus::Paid->value,
                    'payment_type' => $validated['via'] ?? 'ipaymu',
                ]);
                $newlyPaid = true;
            } elseif ($isExpired && !$purchase->isPaid()) {
                $purchase->update(['status' => PurchaseStatus::Expired->value]);
            }

            return ['purchase' => $purchase->fresh(), 'newly_paid' => $newlyPaid];
        });

        if (!$result) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        if ($result['newly_paid']) {
            $purchase = $result['purchase'];
            $course = $purchase->course;
            if ($course) {
                Notification::send(
                    $purchase->user_id,
                    'purchase',
                    'Pembayaran berhasil',
                    'Kursus "'.$course->title.'" sudah dapat dipelajari.',
                    ['course_id' => $course->id, 'order_id' => $purchase->order_id]
                );
            }
        }

        return response()->json(['message' => 'Callback berhasil diproses.']);
    }

    public function returnHandler(Request $request)
    {
        $purchase = Purchase::where('order_id', (string) $request->query('order_id'))->first();

        if (!$purchase) {
            return $this->paymentPage('Transaksi tidak ditemukan', 'Periksa status pembayaran dari aplikasi Eldemy.', '#64748b');
        }

        if ($purchase->isPaid()) {
            return $this->paymentPage('Pembayaran berhasil', 'Kursus sudah aktif. Silakan kembali ke aplikasi Eldemy.', '#15803d');
        }

        return $this->paymentPage('Pembayaran sedang diproses', 'Status akan diperbarui otomatis setelah konfirmasi iPaymu.', '#be185d');
    }

    public function cancelHandler(): \Illuminate\Http\Response
    {
        return $this->paymentPage('Pembayaran dibatalkan', 'Tidak ada akses kursus yang diberikan. Anda dapat mencoba lagi dari aplikasi.', '#b91c1c');
    }

    private function paymentPage(string $title, string $message, string $color): \Illuminate\Http\Response
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $safeColor = htmlspecialchars($color, ENT_QUOTES, 'UTF-8');

        return response(<<<HTML
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{$safeTitle} | Eldemy</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#fff7fa;color:#171019;font-family:Arial,sans-serif;padding:24px;box-sizing:border-box}
        main{width:min(440px,100%);background:#fff;border:1px solid #f6c7d8;border-radius:8px;padding:32px;box-sizing:border-box;text-align:center}
        h1{font-size:24px;margin:0 0 12px;color:{$safeColor}}p{line-height:1.6;color:#655b66;margin:0 0 24px}button{border:0;border-radius:6px;background:#cf2d68;color:#fff;padding:12px 18px;font-weight:700;cursor:pointer}
    </style>
</head>
<body><main><h1>{$safeTitle}</h1><p>{$safeMessage}</p><button onclick="window.close()">Kembali ke aplikasi</button></main></body>
</html>
HTML);
    }
}
