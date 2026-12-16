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
use Tests\TestCase;

class CustomerAndQueueCreationTest extends TestCase
{
    use RefreshDatabase;

    private BarbershopSetting $setting;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setting = BarbershopSetting::factory()->create([
            'is_open' => true,
        ]);
    }

    public function test_customer_can_register_via_valid_qr_code_with_optional_address_empty(): void
    {
        $response = $this->post(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '0812-3456-7890',
            'address' => '',
        ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
            'address' => null,
        ]);

        $queue = Queue::query()->first();
        $this->assertNotNull($queue);
        $this->assertSame('A001', $queue->queue_number);
        $this->assertSame(Queue::STATUS_WAITING, $queue->status);
        $this->assertTrue(Str::isUuid($queue->access_token));

        $response->assertRedirect(route('customer.queue.show', $queue->access_token));
    }

    public function test_queue_numbers_increment_sequentially_and_reset_daily(): void
    {
        $service = app(QueueService::class);
        $dayOne = Carbon::parse('2026-12-16 10:00:00');
        $dayTwo = Carbon::parse('2026-12-17 10:00:00');

        $q1 = $service->registerQueue([
            'name' => 'Pelanggan Satu',
            'whatsapp' => '081211111111',
            'address' => 'Jl. Mawar 1',
        ], $this->setting->qr_token, $dayOne);

        $q2 = $service->registerQueue([
            'name' => 'Pelanggan Dua',
            'whatsapp' => '081222222222',
        ], $this->setting->qr_token, $dayOne);

        $q3NextDay = $service->registerQueue([
            'name' => 'Pelanggan Satu Besok',
            'whatsapp' => '081211111111',
        ], $this->setting->qr_token, $dayTwo);

        $this->assertSame('A001', $q1->queue_number);
        $this->assertSame('A002', $q2->queue_number);
        $this->assertSame('A001', $q3NextDay->queue_number);
    }

    public function test_registration_validates_name_and_whatsapp_format(): void
    {
        $invalidPayloads = [
            ['name' => '', 'whatsapp' => '081234567890'],
            ['name' => 'Budi', 'whatsapp' => ''],
            ['name' => 'Budi', 'whatsapp' => '12345'],
            ['name' => 'Budi', 'whatsapp' => '0215551234'],
            ['name' => 'Budi', 'whatsapp' => '0812abc56789'],
        ];

        foreach ($invalidPayloads as $payload) {
            $response = $this->postJson(
                route('customer.register.store', $this->setting->qr_token),
                $payload
            );

            $response->assertStatus(422);
        }

        $this->assertSame(0, Customer::query()->count());
        $this->assertSame(0, Queue::query()->count());
    }

    public function test_registration_is_rejected_with_invalid_qr_token_or_when_shop_closed(): void
    {
        $this->postJson(route('customer.register.store', 'invalid-qr-token'), [
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
        ])->assertForbidden();

        $this->setting->update(['is_open' => false]);

        $this->postJson(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
        ])->assertStatus(422)->assertJsonValidationErrors('shop');
    }

    public function test_customer_cannot_have_duplicate_active_queue_on_same_day(): void
    {
        $this->postJson(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
        ])->assertCreated();

        // Attempting again with +62 format on the same day while still active must fail
        $this->postJson(route('customer.register.store', $this->setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '+6281234567890',
        ])->assertStatus(422)->assertJsonValidationErrors('whatsapp');

        $this->assertSame(1, Queue::query()->count());
    }

    public function test_status_transitions_and_single_active_serving_rule(): void
    {
        $admin = User::factory()->create();

        $q1 = app(QueueService::class)->registerQueue([
            'name' => 'Andi',
            'whatsapp' => '081200000001',
        ], $this->setting->qr_token);

        $q2 = app(QueueService::class)->registerQueue([
            'name' => 'Rian',
            'whatsapp' => '081200000002',
        ], $this->setting->qr_token);

        $this->actingAs($admin);

        // waiting -> called -> serving
        $this->postJson(route('admin.queues.call', $q1))->assertOk();
        $this->postJson(route('admin.queues.serve', $q1))->assertOk();

        // Call second queue, then try to serve while q1 is still serving -> blocked!
        $this->postJson(route('admin.queues.call', $q2))->assertOk();
        $this->postJson(route('admin.queues.serve', $q2))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        // Complete q1 -> cannot cancel completed queue -> now q2 can be served
        $this->postJson(route('admin.queues.complete', $q1))->assertOk();
        $this->postJson(route('admin.queues.cancel', $q1))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->postJson(route('admin.queues.serve', $q2))->assertOk();

        $q1->refresh();
        $this->assertSame(Queue::STATUS_COMPLETED, $q1->status);
        $this->assertSame($admin->id, $q1->called_by);
        $this->assertSame($admin->id, $q1->completed_by);
        $this->assertNotNull($q1->called_at);
        $this->assertNotNull($q1->started_at);
        $this->assertNotNull($q1->completed_at);
    }

    public function test_tracking_endpoint_prevents_idor_and_hides_sensitive_customer_data(): void
    {
        $queue = app(QueueService::class)->registerQueue([
            'name' => 'Dimas Wijaya',
            'whatsapp' => '081298765432',
            'address' => 'Alamat Rahasia No. 99',
        ], $this->setting->qr_token);

        // Numeric ID access attempt returns 404 (anti-IDOR)
        $this->get('/queue/'.$queue->id)->assertNotFound();

        // Valid UUID returns status without leaking raw WhatsApp or address
        $response = $this->getJson(route('customer.queue.status', $queue->access_token));
        $response->assertOk()
            ->assertJsonPath('queue_number', 'A001')
            ->assertJsonPath('customer_name', 'Dimas Wijaya')
            ->assertJsonMissing(['whatsapp' => '081298765432'])
            ->assertJsonMissing(['address' => 'Alamat Rahasia No. 99']);
    }
}
