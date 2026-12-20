<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QueueMonitorDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_page_and_polling_require_admin_auth_and_hide_customer_pii(): void
    {
        $admin = User::factory()->create();
        $setting = BarbershopSetting::factory()->create([
            'shop_name' => 'KuproyCut',
            'is_open' => true,
        ]);

        // Unauthenticated requests are blocked
        $this->get(route('admin.monitor'))->assertRedirect(route('login'));
        $this->getJson(route('admin.monitor.data'))->assertUnauthorized();

        $service = app(QueueService::class);

        $qServing = $service->registerQueue([
            'name' => 'Danu Anggo',
            'whatsapp' => '08886863707',
            'address' => 'Alamat Pribadi Danu',
        ], $setting->qr_token);

        $qCalled = $service->registerQueue([
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
            'address' => 'Alamat Pribadi Budi',
        ], $setting->qr_token);

        $qWaiting = $service->registerQueue([
            'name' => 'Rian Setiawan',
            'whatsapp' => '081299990000',
        ], $setting->qr_token);

        $service->callQueue($qServing, $admin);
        $service->startServing($qServing, $admin);
        $service->callQueue($qCalled, $admin);

        $this->actingAs($admin);

        // Verify Inertia page render
        $this->get(route('admin.monitor'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Monitor')
                ->where('monitor.current_serving.queue_number', 'A001')
                ->where('monitor.current_serving.customer_name', 'Danu Anggo')
                ->has('monitor.called_queues', 1)
                ->has('monitor.waiting_queues', 1)
                ->has('monitor.board_queues', 2)
            );

        // Verify polling JSON payload & zero WhatsApp/address exposure on public TV display
        $pollResponse = $this->getJson(route('admin.monitor.data'));
        $pollResponse->assertOk()
            ->assertJsonPath('current_serving.queue_number', 'A001')
            ->assertJsonPath('board_queues.0.queue_number', 'A002')
            ->assertJsonPath('board_queues.1.queue_number', 'A003')
            ->assertDontSee('08886863707')
            ->assertDontSee('081234567890')
            ->assertDontSee('Alamat Pribadi Danu');

        // Verify recall endpoint updates called_at for called queue and rejects waiting queue
        $this->postJson(route('admin.queues.recall', $qCalled))->assertOk();
        $this->postJson(route('admin.queues.recall', $qWaiting))->assertStatus(422);
    }
}
