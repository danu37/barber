<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\Customer;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QueueTrackingAndCustomerHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private BarbershopSetting $setting;
    private QueueService $queueService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Barber Utama']);
        $this->setting = BarbershopSetting::factory()->create([
            'shop_name' => 'KuproyCut',
            'address' => 'Jl. Melati No. 12',
            'is_open' => true,
        ]);
        $this->queueService = app(QueueService::class);
    }

    public function test_polling_endpoint_returns_lean_payload_and_reflects_live_status_changes(): void
    {
        $q1 = $this->register('Andi', '081210001111', 'Alamat Rahasia Andi');
        $q2 = $this->register('Budi', '081210002222', 'Alamat Rahasia Budi');

        // Initial poll for q2: waiting, 1 ahead, nobody serving yet
        $poll1 = $this->getJson(route('customer.queue.status', $q2->access_token));
        $poll1->assertOk()
            ->assertJsonPath('queue_number', 'A002')
            ->assertJsonPath('status', Queue::STATUS_WAITING)
            ->assertJsonPath('queues_ahead', 1)
            ->assertJsonPath('currently_serving_number', null)
            // Lean polling omits static barbershop block and never leaks PII
            ->assertJsonMissingPath('barbershop')
            ->assertJsonMissingPath('whatsapp')
            ->assertJsonMissingPath('address')
            ->assertDontSee('081210002222')
            ->assertDontSee('Alamat Rahasia Budi');

        // q1 starts serving -> q2 poll automatically shows A001 as currently_serving_number
        $this->queueService->callQueue($q1, $this->admin);
        $this->queueService->startServing($q1, $this->admin);

        $this->getJson(route('customer.queue.status', $q2->access_token))
            ->assertOk()
            ->assertJsonPath('currently_serving_number', 'A001')
            ->assertJsonPath('queues_ahead', 1);

        // q1 completes, q2 is called -> q2 poll reflects called status and 0 ahead
        $this->queueService->completeQueue($q1, $this->admin);
        $this->queueService->callQueue($q2, $this->admin);

        $this->getJson(route('customer.queue.status', $q2->access_token))
            ->assertOk()
            ->assertJsonPath('status', Queue::STATUS_CALLED)
            ->assertJsonPath('currently_serving_number', null)
            ->assertJsonPath('queues_ahead', 0)
            ->assertJsonPath('estimated_wait_minutes', 0);
    }

    public function test_queue_position_excludes_completed_skipped_and_cancelled_and_uses_historical_duration(): void
    {
        // Create 2 completed historical haircuts with realistic durations: 20 min & 26 min (avg = 23 min)
        $hist1 = Queue::factory()->create([
            'queue_number' => 'A001',
            'queue_date' => Carbon::yesterday()->toDateString(),
            'status' => Queue::STATUS_COMPLETED,
            'called_at' => Carbon::yesterday()->setTime(10, 0),
            'started_at' => Carbon::yesterday()->setTime(10, 2),
            'completed_at' => Carbon::yesterday()->setTime(10, 22), // 20 minutes
        ]);
        $this->assertNotNull($hist1->id);

        // With only 1 historical sample (< 2 min_historical_samples), fallback estimate is marked appropriately
        $statsBefore = $this->queueService->calculateHistoricalServiceStats();
        $this->assertFalse($statsBefore['has_historical_average']);
        $this->assertSame('fallback_estimate', $statsBefore['estimation_basis']);

        // Add second historical completed sample (26 minutes -> average of 20 & 26 = 23 minutes)
        Queue::factory()->create([
            'queue_number' => 'A002',
            'queue_date' => Carbon::yesterday()->toDateString(),
            'status' => Queue::STATUS_COMPLETED,
            'called_at' => Carbon::yesterday()->setTime(11, 0),
            'started_at' => Carbon::yesterday()->setTime(11, 4),
            'completed_at' => Carbon::yesterday()->setTime(11, 30), // 26 minutes
        ]);

        // Today's queues:
        $qCompleted = $this->register('Selesai Hari Ini', '081230000001'); // A001
        $qCancelled = $this->register('Batal Hari Ini', '081230000002');   // A002
        $qSkipped = $this->register('Lewat Hari Ini', '081230000003');     // A003
        $qServing = $this->register('Dilayani Hari Ini', '081230000004');  // A004
        $qWaiting1 = $this->register('Menunggu Satu', '081230000005');     // A005
        $qWaiting2 = $this->register('Menunggu Dua', '081230000006');      // A006

        // Settle statuses for A001..A004 (A001 quick completed <1m ignored by outlier guard so avg stays 23m)
        $this->queueService->callQueue($qCompleted, $this->admin);
        $this->queueService->startServing($qCompleted, $this->admin);
        $this->queueService->completeQueue($qCompleted, $this->admin);

        $this->queueService->cancelQueue($qCancelled, $this->admin);
        $this->queueService->skipQueue($qSkipped, $this->admin);

        $this->queueService->callQueue($qServing, $this->admin);
        $this->queueService->startServing($qServing, $this->admin);

        // Verify A005 has only 1 queue ahead (A004 serving) and estimated wait = 1 * 23 = 23 min
        $tracking5 = $this->queueService->getTrackingData($qWaiting1->access_token);
        $this->assertSame(1, $tracking5['queues_ahead']);
        $this->assertTrue($tracking5['has_historical_average']);
        $this->assertSame('historical', $tracking5['estimation_basis']);
        $this->assertSame(23, $tracking5['average_service_minutes']);
        $this->assertSame(23, $tracking5['estimated_wait_minutes']);

        // Verify A006 has 2 queues ahead (A004 serving + A005 waiting) and estimated wait = 2 * 23 = 46 min
        $tracking6 = $this->queueService->getTrackingData($qWaiting2->access_token);
        $this->assertSame(2, $tracking6['queues_ahead']);
        $this->assertSame(46, $tracking6['estimated_wait_minutes']);
    }

    public function test_admin_customer_history_supports_search_date_filter_and_detail_view(): void
    {
        $day1 = Carbon::parse('2026-12-10 10:00:00');
        $day2 = Carbon::parse('2026-12-16 14:00:00');

        // Budi visits twice (Dec 10 & Dec 16)
        $budiVisit1 = $this->queueService->registerQueue([
            'name' => 'Budi Santoso',
            'whatsapp' => '081255551111',
            'address' => 'Jl. Kenanga 10',
        ], $this->setting->qr_token, $day1);
        $this->completeWithDuration($budiVisit1, $day1, 18);

        $budiVisit2 = $this->queueService->registerQueue([
            'name' => 'Budi Santoso',
            'whatsapp' => '081255551111',
        ], $this->setting->qr_token, $day2);
        $this->completeWithDuration($budiVisit2, $day2, 22);

        // Rian visits only on Dec 10
        $rianVisit = $this->queueService->registerQueue([
            'name' => 'Rian Setiawan',
            'whatsapp' => '081255552222',
        ], $this->setting->qr_token, $day1);
        $this->completeWithDuration($rianVisit, $day1, 15);

        // Privacy check: guest cannot view admin customer pages
        $this->get(route('admin.customers.index'))->assertRedirect(route('login'));
        $this->get(route('admin.customers.show', $budiVisit1->customer_id))->assertRedirect(route('login'));

        $this->actingAs($this->admin);

        // Search by +62 WhatsApp format finds Budi with total visits = 2 and last_visit_date = 2026-12-16
        $this->get(route('admin.customers.index', ['search' => '+6281255551111']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Index')
                ->has('customers.data', 1)
                ->where('customers.data.0.name', 'Budi Santoso')
                ->where('customers.data.0.completed_visits_count', 2)
                ->where('customers.data.0.last_visit_date', '2026-12-16')
            );

        // Filter customers by visit date 2026-12-16 -> only Budi (Rian did not visit on Dec 16)
        $this->get(route('admin.customers.index', ['date' => '2026-12-16']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('customers.data', 1)
                ->where('customers.data.0.name', 'Budi Santoso')
            );

        // Customer detail page + date filter on customer's queue history
        $this->get(route('admin.customers.show', [
            'customer' => $budiVisit1->customer_id,
            'date' => '2026-12-10',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Show')
                ->where('customer.name', 'Budi Santoso')
                ->where('customer.completed_visits_count', 2)
                ->where('customer.last_visit_date', '2026-12-16')
                ->has('customer.queues', 1)
                ->where('customer.queues.0.queue_date', '2026-12-10')
                ->where('customer.queues.0.duration_minutes', 18)
            );
    }

    public function test_customer_without_any_queue_history_renders_safely_in_list_and_detail(): void
    {
        $newCustomer = Customer::factory()->create([
            'name' => 'Pelanggan Tanpa Riwayat',
            'whatsapp' => '081299997777',
            'address' => null,
        ]);

        $this->actingAs($this->admin);

        $this->get(route('admin.customers.index', ['search' => 'Tanpa Riwayat']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Index')
                ->has('customers.data', 1)
                ->where('customers.data.0.name', 'Pelanggan Tanpa Riwayat')
                ->where('customers.data.0.queues_count', 0)
                ->where('customers.data.0.completed_visits_count', 0)
                ->where('customers.data.0.last_visit_date', null)
            );

        $this->get(route('admin.customers.show', $newCustomer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Customers/Show')
                ->where('customer.name', 'Pelanggan Tanpa Riwayat')
                ->where('customer.queues_count', 0)
                ->where('customer.completed_visits_count', 0)
                ->where('customer.last_visit_date', null)
                ->has('customer.queues', 0)
            );
    }

    private function register(string $name, string $whatsapp, ?string $address = null): Queue
    {
        return $this->queueService->registerQueue([
            'name' => $name,
            'whatsapp' => $whatsapp,
            'address' => $address,
        ], $this->setting->qr_token);
    }

    private function completeWithDuration(Queue $queue, Carbon $baseTime, int $durationMinutes): void
    {
        $queue->update([
            'status' => Queue::STATUS_COMPLETED,
            'called_by' => $this->admin->id,
            'completed_by' => $this->admin->id,
            'called_at' => $baseTime->copy(),
            'started_at' => $baseTime->copy()->addMinute(),
            'completed_at' => $baseTime->copy()->addMinutes(1 + $durationMinutes),
        ]);
    }
}
