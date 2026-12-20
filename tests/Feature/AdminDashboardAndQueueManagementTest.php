<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardAndQueueManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private BarbershopSetting $setting;
    private QueueService $queueService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Admin Barber']);
        $this->setting = BarbershopSetting::factory()->create([
            'shop_name' => 'KuproyCut',
            'opening_time' => '09:00:00',
            'closing_time' => '21:00:00',
            'is_open' => true,
        ]);
        $this->queueService = app(QueueService::class);
    }

    public function test_dashboard_displays_real_mysql_statistics_current_serving_and_shop_info(): void
    {
        $q1 = $this->registerCustomer('Pelanggan Satu', '081210000001'); // completed
        $q2 = $this->registerCustomer('Pelanggan Dua', '081210000002');  // serving
        $q3 = $this->registerCustomer('Pelanggan Tiga', '081210000003'); // called
        $q4 = $this->registerCustomer('Pelanggan Empat', '081210000004'); // waiting
        $q5 = $this->registerCustomer('Pelanggan Lima', '081210000005'); // cancelled
        $q6 = $this->registerCustomer('Pelanggan Enam', '081210000006'); // skipped

        // Drive transitions via real QueueService
        $this->queueService->callQueue($q1, $this->admin);
        $this->queueService->startServing($q1, $this->admin);
        $this->queueService->completeQueue($q1, $this->admin);

        $this->queueService->callQueue($q2, $this->admin);
        $this->queueService->startServing($q2, $this->admin);

        $this->queueService->callQueue($q3, $this->admin);
        $this->queueService->cancelQueue($q5, $this->admin);
        $this->queueService->skipQueue($q6, $this->admin);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('statistics.total', 6)
                ->where('statistics.waiting', 1)
                ->where('statistics.called', 1)
                ->where('statistics.serving', 1)
                ->where('statistics.completed', 1)
                ->where('statistics.cancelled', 1)
                ->where('statistics.skipped', 1)
                ->where('statistics.current_serving.queue_number', $q2->queue_number)
                ->where('barbershop.shop_name', 'KuproyCut')
                ->where('barbershop.is_open', true)
                ->has('queues', 6)
            );

        $this->assertSame(Queue::STATUS_WAITING, $q4->fresh()->status);
    }

    public function test_queue_management_supports_all_status_filters_and_name_or_number_search(): void
    {
        $q1 = $this->registerCustomer('Budi Santoso', '081211110001'); // A001 - completed
        $q2 = $this->registerCustomer('Andi Pratama', '081211110002'); // A002 - serving
        $q3 = $this->registerCustomer('Rian Setiawan', '081211110003'); // A003 - called
        $q4 = $this->registerCustomer('Dimas Wijaya', '081211110004'); // A004 - waiting
        $q5 = $this->registerCustomer('Eko Saputra', '081211110005');  // A005 - cancelled
        $q6 = $this->registerCustomer('Fajar Nugroho', '081211110006'); // A006 - skipped

        $this->queueService->callQueue($q1, $this->admin);
        $this->queueService->startServing($q1, $this->admin);
        $this->queueService->completeQueue($q1, $this->admin);

        $this->queueService->callQueue($q2, $this->admin);
        $this->queueService->startServing($q2, $this->admin);

        $this->queueService->callQueue($q3, $this->admin);
        $this->queueService->cancelQueue($q5, $this->admin);
        $this->queueService->skipQueue($q6, $this->admin);

        $this->actingAs($this->admin);

        // Filter by each status
        foreach ([
            Queue::STATUS_WAITING => 'A004',
            Queue::STATUS_CALLED => 'A003',
            Queue::STATUS_SERVING => 'A002',
            Queue::STATUS_COMPLETED => 'A001',
            Queue::STATUS_CANCELLED => 'A005',
            Queue::STATUS_SKIPPED => 'A006',
        ] as $status => $expectedNumber) {
            $this->get(route('admin.queues.index', ['status' => $status]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Admin/Queues/Index')
                    ->has('queues', 1)
                    ->where('queues.0.queue_number', $expectedNumber)
                    ->where('queues.0.customer.whatsapp', fn (string $wa) => str_starts_with($wa, '0812'))
                );
        }

        // Search by customer name
        $this->get(route('admin.queues.index', ['search' => 'Rian']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('queues', 1)
                ->where('queues.0.queue_number', 'A003')
            );

        // Search by queue number
        $this->get(route('admin.queues.index', ['search' => 'A004']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('queues', 1)
                ->where('queues.0.customer.name', 'Dimas Wijaya')
            );
    }

    public function test_all_allowed_status_transitions_work_properly(): void
    {
        $this->actingAs($this->admin);

        // 1. waiting -> called -> serving -> completed
        $q1 = $this->registerCustomer('Pelanggan Utama', '081233330001');

        $this->post(route('admin.queues.call', $q1))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(Queue::STATUS_CALLED, $q1->fresh()->status);
        $this->assertSame($this->admin->id, $q1->fresh()->called_by);
        $this->assertNotNull($q1->fresh()->called_at);

        $this->post(route('admin.queues.serve', $q1))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(Queue::STATUS_SERVING, $q1->fresh()->status);
        $this->assertNotNull($q1->fresh()->started_at);

        $this->post(route('admin.queues.complete', $q1))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(Queue::STATUS_COMPLETED, $q1->fresh()->status);
        $this->assertSame($this->admin->id, $q1->fresh()->completed_by);
        $this->assertNotNull($q1->fresh()->completed_at);

        // 2. waiting -> skipped & called -> skipped
        $qSkipFromWaiting = $this->registerCustomer('Skip Waiting', '081233330002');
        $this->post(route('admin.queues.skip', $qSkipFromWaiting))->assertRedirect();
        $this->assertSame(Queue::STATUS_SKIPPED, $qSkipFromWaiting->fresh()->status);

        $qSkipFromCalled = $this->registerCustomer('Skip Called', '081233330003');
        $this->post(route('admin.queues.call-next'))->assertRedirect();
        $this->assertSame(Queue::STATUS_CALLED, $qSkipFromCalled->fresh()->status);
        $this->post(route('admin.queues.skip', $qSkipFromCalled))->assertRedirect();
        $this->assertSame(Queue::STATUS_SKIPPED, $qSkipFromCalled->fresh()->status);

        // 3. waiting -> cancelled & called -> cancelled
        $qCancelFromWaiting = $this->registerCustomer('Cancel Waiting', '081233330004');
        $this->post(route('admin.queues.cancel', $qCancelFromWaiting))->assertRedirect();
        $this->assertSame(Queue::STATUS_CANCELLED, $qCancelFromWaiting->fresh()->status);
        $this->assertNotNull($qCancelFromWaiting->fresh()->cancelled_at);

        $qCancelFromCalled = $this->registerCustomer('Cancel Called', '081233330005');
        $this->post(route('admin.queues.call', $qCancelFromCalled))->assertRedirect();
        $this->post(route('admin.queues.cancel', $qCancelFromCalled))->assertRedirect();
        $this->assertSame(Queue::STATUS_CANCELLED, $qCancelFromCalled->fresh()->status);
    }

    public function test_all_disallowed_transitions_and_business_rule_violations_are_rejected(): void
    {
        $this->actingAs($this->admin);

        $qWaiting = $this->registerCustomer('Antrean Waiting', '081244440001');
        $qActiveServing = $this->registerCustomer('Antrean Serving', '081244440002');
        $qSecondCalled = $this->registerCustomer('Antrean Called Kedua', '081244440003');

        // Rule A: Cannot complete a queue that has not been served (waiting -> completed, called -> completed)
        $this->postJson(route('admin.queues.complete', $qWaiting))->assertStatus(422);
        $this->assertSame(Queue::STATUS_WAITING, $qWaiting->fresh()->status);

        // Rule B: Cannot start serving directly from waiting without calling first (waiting -> serving)
        $this->postJson(route('admin.queues.serve', $qWaiting))->assertStatus(422);
        $this->assertSame(Queue::STATUS_WAITING, $qWaiting->fresh()->status);

        // Move qActiveServing to serving, and qSecondCalled to called
        $this->postJson(route('admin.queues.call', $qActiveServing))->assertOk();
        $this->postJson(route('admin.queues.complete', $qActiveServing))->assertStatus(422); // called -> completed is forbidden!
        $this->postJson(route('admin.queues.serve', $qActiveServing))->assertOk();

        $this->postJson(route('admin.queues.call', $qSecondCalled))->assertOk();

        // Rule C: Only ONE queue can be serving at a time
        $this->postJson(route('admin.queues.serve', $qSecondCalled))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
        $this->assertSame(Queue::STATUS_CALLED, $qSecondCalled->fresh()->status);

        // Rule D: Cannot cancel or skip an actively serving queue (must complete)
        $this->postJson(route('admin.queues.cancel', $qActiveServing))->assertStatus(422);
        $this->postJson(route('admin.queues.skip', $qActiveServing))->assertStatus(422);
        $this->assertSame(Queue::STATUS_SERVING, $qActiveServing->fresh()->status);

        // Complete qActiveServing -> Rule E: Completed queue cannot be called, served, skipped, or cancelled again
        $this->postJson(route('admin.queues.complete', $qActiveServing))->assertOk();

        foreach (['call', 'serve', 'complete', 'skip', 'cancel'] as $forbiddenAction) {
            $this->postJson(route("admin.queues.{$forbiddenAction}", $qActiveServing))->assertStatus(422);
        }
        $this->assertSame(Queue::STATUS_COMPLETED, $qActiveServing->fresh()->status);

        // Rule F: Cancelled and skipped queues cannot transition further
        $this->postJson(route('admin.queues.cancel', $qSecondCalled))->assertOk();
        foreach (['call', 'serve', 'complete', 'skip', 'cancel'] as $forbiddenAction) {
            $this->postJson(route("admin.queues.{$forbiddenAction}", $qSecondCalled))->assertStatus(422);
        }
        $this->assertSame(Queue::STATUS_CANCELLED, $qSecondCalled->fresh()->status);
    }

    public function test_unauthenticated_users_cannot_trigger_any_queue_status_mutation(): void
    {
        $queue = $this->registerCustomer('Pelanggan Aman', '081277770001');

        foreach (['call', 'serve', 'complete', 'skip', 'cancel'] as $action) {
            $this->postJson(route("admin.queues.{$action}", $queue))->assertUnauthorized();
        }

        $this->assertSame(Queue::STATUS_WAITING, $queue->fresh()->status);
    }

    private function registerCustomer(string $name, string $whatsapp): Queue
    {
        return $this->queueService->registerQueue([
            'name' => $name,
            'whatsapp' => $whatsapp,
        ], $this->setting->qr_token);
    }
}
