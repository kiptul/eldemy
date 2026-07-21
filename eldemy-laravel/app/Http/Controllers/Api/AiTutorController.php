<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AiTutorException;
use App\Http\Controllers\Controller;
use App\Services\AiTutorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

class AiTutorController extends Controller
{
    public function __construct(private readonly AiTutorService $aiTutor)
    {
    }

    public function chat(Request $request): JsonResponse
    {
        $historyLimit = max(0, (int) config('ai.history_limit'));
        $validated = $request->validate([
            'character_id' => ['required', 'string', Rule::in(['nara', 'raka'])],
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['nullable', 'array', "max:{$historyLimit}"],
            'history.*.role' => ['required_with:history', 'string', Rule::in(['user', 'assistant'])],
            'history.*.content' => ['required_with:history', 'string', 'max:1000'],
        ]);

        $message = trim($validated['message']);
        if ($message === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pertanyaan tidak boleh kosong.',
                'errors' => ['message' => ['Pertanyaan tidak boleh kosong.']],
            ], 422);
        }

        $userLimit = max(1, (int) config('ai.daily_message_limit'));
        $globalLimit = max(1, (int) config('ai.global_daily_message_limit'));
        $userKey = 'ai-tutor:user:'.$request->user()->getAuthIdentifier().':'.now()->toDateString();
        $globalKey = 'ai-tutor:global:'.now()->toDateString();

        if (RateLimiter::tooManyAttempts($userKey, $userLimit)) {
            return $this->limitResponse('Batas pesan harianmu untuk AI Tutor sudah tercapai. Coba lagi besok.');
        }

        if (RateLimiter::tooManyAttempts($globalKey, $globalLimit)) {
            return $this->limitResponse('Quota demo AI Tutor hari ini sudah habis. Silakan coba lagi besok.');
        }

        // Hit sebelum memanggil provider agar request paralel tidak melampaui
        // quota Free Plan. Satu percobaan tetap dihitung, termasuk saat provider
        // sedang gagal, supaya retry otomatis tidak menghabiskan quota global.
        $decaySeconds = max(1, now()->diffInSeconds(now()->endOfDay()) + 1);
        RateLimiter::hit($userKey, $decaySeconds);
        RateLimiter::hit($globalKey, $decaySeconds);

        try {
            $reply = $this->aiTutor->reply(
                $validated['character_id'],
                $message,
                $validated['history'] ?? [],
            );
        } catch (AiTutorException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->httpStatus);
        } catch (\Throwable $exception) {
            // Jangan menulis isi pertanyaan pengguna ke log karena chat bisa
            // memuat data sensitif yang tidak disengaja.
            Log::error('AI Tutor gagal memproses respons.', [
                'user_id' => $request->user()->getAuthIdentifier(),
                'exception' => $exception::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi gangguan pada AI Tutor. Silakan coba lagi nanti.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'reply' => $reply,
                'remaining_messages' => RateLimiter::remaining($userKey, $userLimit),
            ],
        ]);
    }

    private function limitResponse(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 429);
    }
}
