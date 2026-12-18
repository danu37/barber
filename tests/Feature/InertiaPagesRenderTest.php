<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_customer_inertia_pages_render_correctly(): void
    {
        $setting = BarbershopSetting::factory()->create(['is_open' => true]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->missing('qrSvg')
                ->missing('registrationUrl')
                ->missing('barbershop.qr_token')
            )
            ->assertDontSee($setting->qr_token);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

        $this->get(route('customer.register', $setting->qr_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Register')
                ->where('qrToken', $setting->qr_token)
            );

        $queue = app(QueueService::class)->registerQueue([
            'name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
        ], $setting->qr_token);

        $this->get(route('customer.queue.success', $queue->access_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Success')
                ->where('queue.queue_number', 'A001')
            );

        $this->get(route('customer.queue.show', $queue->access_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Tracking')
                ->where('queue.queue_number', 'A001')
            );

        $this->get(route('customer.queue.history', $queue->access_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/History')
                ->where('data.customer_name', 'Budi Santoso')
            );
    }

    public function test_all_admin_inertia_pages_render_with_real_backend_props(): void
    {
        $admin = User::factory()->create();
        $setting = BarbershopSetting::factory()->create(['is_open' => true]);

        $queue = app(QueueService::class)->registerQueue([
            'name' => 'Rian Setiawan',
            'whatsapp' => '081299998888',
        ], $setting->qr_token);

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('statistics.total', 1)
                ->has('queues', 1)
            );

        $this->get(route('admin.queues.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Queues/Index'));

        $this->get(route('admin.customers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers/Index'));

        $this->get(route('admin.customers.show', $queue->customer_id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers/Show'));

        $this->get(route('admin.history.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/History/Index'));

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Settings/Edit'));

        $this->get(route('admin.qrcode.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/QrCode')
                ->where('qrSvg', fn (string $svg) => str_contains($svg, '<svg'))
            );
    }
}
