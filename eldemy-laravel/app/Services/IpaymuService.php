<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IpaymuService
{
    /**
     * @return array{payment_url: string, session_id: string|null}
     */
    public function createPayment(Course $course, User $user, Purchase $purchase): array
    {
        $va = (string) config('ipaymu.va');
        $apiKey = (string) config('ipaymu.api_key');
        $callbackToken = (string) config('ipaymu.callback_token');

        if ($va === '' || $apiKey === '' || $callbackToken === '') {
            throw new RuntimeException('Konfigurasi iPaymu belum lengkap.');
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $orderId = rawurlencode($purchase->order_id);
        $body = [
            'product' => [mb_substr($course->title, 0, 50)],
            'qty' => [1],
            'price' => [(int) $purchase->amount],
            'description' => ['Pembelian kursus: '.$course->title],
            'returnUrl' => $appUrl.'/api/ipaymu/return?order_id='.$orderId,
            'notifyUrl' => $appUrl.'/api/ipaymu/callback?token='.rawurlencode($callbackToken),
            'cancelUrl' => $appUrl.'/api/ipaymu/cancel?order_id='.$orderId,
            'referenceId' => $purchase->order_id,
            'buyerName' => $user->name,
            'buyerEmail' => $user->email,
        ];

        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $hashedBody = strtolower(hash('sha256', $json));
        $signature = hash_hmac(
            'sha256',
            'POST:'.$va.':'.$hashedBody.':'.$apiKey,
            $apiKey
        );
        $baseUrl = config('ipaymu.is_production')
            ? 'https://my.ipaymu.com/api/v2/payment'
            : 'https://sandbox.ipaymu.com/api/v2/payment';

        $response = Http::timeout(30)
            ->acceptJson()
            ->withHeaders([
                'va' => $va,
                'signature' => $signature,
                'timestamp' => now()->format('YmdHis'),
            ])
            ->withBody($json, 'application/json')
            ->post($baseUrl);

        $result = $response->json();
        if ($response->failed()
            || (int) ($result['Status'] ?? 0) !== 200
            || empty($result['Data']['Url'])) {
            throw new RuntimeException('iPaymu menolak pembuatan transaksi.');
        }

        return [
            'payment_url' => (string) $result['Data']['Url'],
            'session_id' => isset($result['Data']['SessionId'])
                ? (string) $result['Data']['SessionId']
                : null,
        ];
    }
}
