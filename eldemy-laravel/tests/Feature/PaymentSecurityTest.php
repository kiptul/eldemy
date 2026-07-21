<?php

namespace Tests\Feature;

use App\Enums\PurchaseStatus;
use App\Models\Course;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_rejects_missing_or_invalid_callback_token(): void
    {
        $this->postJson('/api/ipaymu/callback', ['reference_id' => 'ORDER-1'])
            ->assertUnauthorized();
        $this->postJson('/api/ipaymu/callback?token=wrong', ['reference_id' => 'ORDER-1'])
            ->assertUnauthorized();
    }

    public function test_valid_webhook_marks_order_paid_only_once(): void
    {
        [$purchase] = $this->createPendingPurchase();
        $payload = [
            'reference_id' => $purchase->order_id,
            'status_code' => 1,
            'status' => 'berhasil',
            'via' => 'va',
        ];

        $url = '/api/ipaymu/callback?token='.config('ipaymu.callback_token');
        $this->postJson($url, $payload)->assertOk();
        $this->postJson($url, $payload)->assertOk();

        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'status' => PurchaseStatus::Paid->value,
            'payment_type' => 'va',
        ]);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_failed_callback_cannot_downgrade_an_already_paid_order(): void
    {
        [$purchase] = $this->createPendingPurchase();
        $purchase->update(['status' => PurchaseStatus::Paid->value]);

        $this->postJson('/api/ipaymu/callback?token='.config('ipaymu.callback_token'), [
            'reference_id' => $purchase->order_id,
            'status_code' => -1,
            'status' => 'expired',
        ])->assertOk();

        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'status' => PurchaseStatus::Paid->value,
        ]);
    }

    public function test_user_cannot_read_another_users_order_status(): void
    {
        [$purchase] = $this->createPendingPurchase();
        $otherUser = User::factory()->create(['role' => User::ROLE_PESERTA]);
        Sanctum::actingAs($otherUser);

        $this->postJson('/api/checkout/status', ['order_id' => $purchase->order_id])
            ->assertNotFound();
    }

    public function test_checkout_creates_signed_ipaymu_request_with_protected_callback(): void
    {
        $participant = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $course = $this->createCourse();
        Sanctum::actingAs($participant);
        Http::fake([
            'https://sandbox.ipaymu.com/api/v2/payment' => Http::response([
                'Status' => 200,
                'Data' => [
                    'Url' => 'https://sandbox.ipaymu.com/payment/session',
                    'SessionId' => 'SESSION-1',
                ],
            ]),
        ]);

        $this->postJson('/api/checkout', ['course_id' => $course->id])
            ->assertOk()
            ->assertJsonPath('status', PurchaseStatus::Pending->value)
            ->assertJsonPath('payment_url', 'https://sandbox.ipaymu.com/payment/session');

        Http::assertSent(function (Request $request) {
            $payload = json_decode($request->body(), true);

            return $request->url() === 'https://sandbox.ipaymu.com/api/v2/payment'
                && str_contains($payload['notifyUrl'], 'token=test-callback-token')
                && $request->hasHeader('signature')
                && $request->hasHeader('va');
        });
    }

    public function test_paid_course_cannot_be_bought_twice(): void
    {
        [$purchase, $participant, $course] = $this->createPendingPurchase();
        $purchase->update(['status' => PurchaseStatus::Paid->value]);
        Sanctum::actingAs($participant);

        $this->postJson('/api/checkout', ['course_id' => $course->id])
            ->assertConflict();
    }

    /** @return array{Purchase, User, Course} */
    private function createPendingPurchase(): array
    {
        $participant = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $course = $this->createCourse();
        $purchase = Purchase::create([
            'user_id' => $participant->id,
            'course_id' => $course->id,
            'order_id' => 'ORDER-'.uniqid(),
            'amount' => 10000,
            'status' => PurchaseStatus::Pending->value,
        ]);

        return [$purchase, $participant, $course];
    }

    private function createCourse(): Course
    {
        $instructor = User::factory()->create(['role' => User::ROLE_INSTRUKTUR]);

        return Course::create([
            'tipe' => 'kursus',
            'instructor_id' => $instructor->id,
            'title' => 'Paid Course',
            'description' => 'Course description',
            'skill_level' => 'UMUM',
            'category' => 'Test',
            'base_price' => 10000,
        ]);
    }
}
