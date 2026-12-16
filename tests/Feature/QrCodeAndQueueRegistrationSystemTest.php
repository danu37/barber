<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\Customer;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QrCodeAndQueueRegistrationSystemTest extends TestCase
{
    use RefreshDatabase;

    private BarbershopSetting $setting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setting = BarbershopSetting::factory()->create([
            'shop_name' => 'KuproyCut',
            'address' => 'Jl. Melati No. 12, Jakarta',
            'phone' => '081234567890',
            'opening_time' => '09:00:00',
            'closing_time' => '21:00:00',
            'is_open' => true,
        ]);
    }

    public function test_admin_can_view_download_and_regenerate_qr_code(): void
    {
        $admin = User::factory()->create();
        $originalToken = $this->setting->qr_token;

        $this->actingAs($admin);

        // 1. View QR Code in admin dashboard
        $this->get(route('admin.qrcode.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/QrCode')
                ->where('setting.qr_token', $originalToken)
                ->where('qrSvg', fn (string $svg) => str_contains($svg, '<svg'))
            );

        // 2. Download QR Code SVG
        $downloadResponse = $this->get(route('admin.qrcode.download'));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $downloadResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="qrcode-kuproycut.svg"', (string) $downloadResponse->headers->get('Content-Disposition'));
        $this->assertStringContainsString('<svg', $downloadResponse->getContent());

        // 3. Regenerate QR Code UUID token -> old token becomes invalid
        $this->post(route('admin.qrcode.regenerate'))->assertRedirect();

        $this->setting->refresh();
        $this->assertTrue(Str::isUuid($this->setting->qr_token));
        $this->assertNotSame($originalToken, $this->setting->qr_token);

        // Old QR token is now rejected (403)
        $this->get(route('customer.register', $originalToken))->assertForbidden();
        $this->postJson(route('customer.register.store', $originalToken), [
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
        ])->assertForbidden();

        // New QR token works
        $this->get(route('customer.register', $this->setting->qr_token))->assertOk();
    }

    public function test_normal_registration_redirects_to_tracking_with_complete_privacy_safe_payload(): void
    {
        $service = app(QueueService::class);

        // Seed 2 earlier customers so queues_ahead & estimated_wait_minutes can be verified
        $first = $service->registerQueue([
            'name' => 'Pelanggan Pertama',
            'whatsapp' => '081200000001',
        ], $this->setting->qr_token);

        $admin = User::factory()->create();
        $service->callQueue($first, $admin);
        $service->startServing($first, $admin);

        $service->registerQueue([
            'name' => 'Pelanggan Kedua',
            'whatsapp' => '081200000002',
        ], $this->setting->qr_token);

        // Third customer registers via HTTP form
        $response = $this->post(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '0812-3456-7890',
            'address' => 'Jl. Rahasia Privasi No. 88',
        ]);

        $queue = Queue::query()->where('queue_number', 'A003')->firstOrFail();
        $response->assertRedirect(route('customer.queue.show', $queue->access_token));

        // Follow redirect to tracking page and verify all 6 required fields + zero PII/qr_token leak
        $trackingPage = $this->get(route('customer.queue.show', $queue->access_token));
        $trackingPage->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Tracking')
                ->where('queue.queue_number', 'A003')
                ->where('queue.customer_name', 'Budi Santoso')
                ->where('queue.status', Queue::STATUS_WAITING)
                ->where('queue.currently_serving_number', 'A001')
                ->where('queue.queues_ahead', 2)
                ->where('queue.estimated_wait_minutes', 30)
                ->where('queue.barbershop.shop_name', 'KuproyCut')
                ->where('queue.barbershop.address', 'Jl. Melati No. 12, Jakarta')
                ->missing('queue.whatsapp')
                ->missing('queue.address')
                ->missing('queue.barbershop.qr_token')
            );
    }

    public function test_invalid_qr_tokens_are_rejected_for_get_and_post(): void
    {
        $randomWrongUuid = (string) Str::uuid();

        foreach (['not-a-uuid', '1', $randomWrongUuid] as $invalidToken) {
            $this->get(route('customer.register', $invalidToken))->assertForbidden();

            $this->postJson(route('customer.register.store', $invalidToken), [
                'name' => 'Budi Santoso',
                'whatsapp' => '081234567890',
            ])->assertForbidden();
        }

        $this->assertSame(0, Queue::query()->count());
    }

    public function test_registration_rejected_when_barbershop_is_closed(): void
    {
        $this->setting->update(['is_open' => false]);

        $this->postJson(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
        ])->assertStatus(422)->assertJsonValidationErrors('shop');

        $this->assertSame(0, Queue::query()->count());
    }

    public function test_sequential_queue_numbers_and_next_day_reset_to_a001(): void
    {
        $service = app(QueueService::class);
        $day1 = Carbon::parse('2026-12-16 10:00:00');
        $day2 = Carbon::parse('2026-12-17 10:00:00');

        $q1 = $service->registerQueue(['name' => 'A', 'whatsapp' => '081210000001'], $this->setting->qr_token, $day1);
        $q2 = $service->registerQueue(['name' => 'B', 'whatsapp' => '081210000002'], $this->setting->qr_token, $day1);
        $q3 = $service->registerQueue(['name' => 'C', 'whatsapp' => '081210000003'], $this->setting->qr_token, $day1);

        $this->assertSame(['A001', 'A002', 'A003'], [$q1->queue_number, $q2->queue_number, $q3->queue_number]);

        $nextDayFirst = $service->registerQueue(['name' => 'D', 'whatsapp' => '081210000004'], $this->setting->qr_token, $day2);
        $nextDaySecond = $service->registerQueue(['name' => 'E', 'whatsapp' => '081210000005'], $this->setting->qr_token, $day2);

        $this->assertSame('A001', $nextDayFirst->queue_number);
        $this->assertSame('A002', $nextDaySecond->queue_number);
    }

    public function test_existing_whatsapp_reuses_customer_record_across_multiple_visits_without_duplication(): void
    {
        $service = app(QueueService::class);
        $admin = User::factory()->create();
        $day1 = Carbon::parse('2026-12-16 10:00:00');
        $day2 = Carbon::parse('2026-12-17 11:00:00');

        // Visit 1 with 0812... format
        $visit1 = $service->registerQueue([
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
            'address' => 'Jl. Lama No. 1',
        ], $this->setting->qr_token, $day1);

        $service->callQueue($visit1, $admin);
        $service->startServing($visit1, $admin);
        $service->completeQueue($visit1, $admin);

        // Visit 2 on next day using +62812... format -> reuses exact same Customer row!
        $visit2 = $service->registerQueue([
            'name' => 'Budi Santoso',
            'whatsapp' => '+62 812-3456-7890',
            'address' => 'Jl. Baru No. 2',
        ], $this->setting->qr_token, $day2);

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame($visit1->customer_id, $visit2->customer_id);
        $this->assertSame('Jl. Baru No. 2', $visit2->customer->address);
        $this->assertSame(2, $visit2->customer->queues()->count());
    }

    public function test_invalid_access_tokens_return_404_and_prevent_idor(): void
    {
        $queue = app(QueueService::class)->registerQueue([
            'name' => 'Dimas',
            'whatsapp' => '081277778888',
        ], $this->setting->qr_token);

        $unregisteredUuid = (string) Str::uuid();

        foreach ([(string) $queue->id, 'invalid-token', $unregisteredUuid] as $badToken) {
            $this->get("/queue/{$badToken}")->assertNotFound();
            $this->getJson("/queue/{$badToken}/status")->assertNotFound();
            $this->get("/queue/{$badToken}/history")->assertNotFound();
        }
    }

    public function test_excessive_repeated_registration_attempts_are_rate_limited(): void
    {
        // Same WhatsApp bucket is limited to 5 requests per minute
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('customer.register.store', $this->setting->qr_token), [
                'name' => 'Spammer',
                'whatsapp' => '081299990000',
            ]);
        }

        $sixthAttempt = $this->postJson(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Spammer',
            'whatsapp' => '081299990000',
        ]);

        $sixthAttempt->assertStatus(429);
    }
}
