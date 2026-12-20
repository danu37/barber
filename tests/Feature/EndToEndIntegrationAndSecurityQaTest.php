<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\Customer;
use App\Models\Queue;
use App\Models\QueueCounter;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EndToEndIntegrationAndSecurityQaTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_13_step_end_to_end_functional_journey(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@kuproycut.test',
            'password' => Hash::make('AdminPass123!'),
        ]);

        $setting = BarbershopSetting::factory()->create([
            'shop_name' => 'KuproyCut',
            'is_open' => true,
        ]);

        // 1. Admin login
        $this->post(route('login.store'), [
            'email' => 'admin@kuproycut.test',
            'password' => 'AdminPass123!',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // 2. Admin views dashboard (0 queues initially)
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('statistics.total', 0)
            );

        // 3. Admin opens QR Code management page
        $this->get(route('admin.qrcode.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Settings/QrCode')
                ->where('setting.qr_token', $setting->qr_token)
            );

        // Logout admin to simulate separate unauthenticated customer session
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // 4. Customer scans QR Code -> opens registration form
        $this->get(route('customer.register', $setting->qr_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Register')
                ->where('barbershop.is_open', true)
            );

        // 5 & 6. Customer submits registration form -> system generates queue A001
        $registerResponse = $this->post(route('customer.register.store', $setting->qr_token), [
            'name' => 'Budi Santoso',
            'whatsapp' => '0812-7777-8888',
            'address' => 'Jl. Melati No. 12',
        ]);

        $queue = Queue::query()->firstOrFail();
        $this->assertSame('A001', $queue->queue_number);
        $this->assertSame(Queue::STATUS_WAITING, $queue->status);
        $registerResponse->assertRedirect(route('customer.queue.show', $queue->access_token));

        // 7. Customer views queue number & live tracking page
        $this->get(route('customer.queue.show', $queue->access_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/Tracking')
                ->where('queue.queue_number', 'A001')
                ->where('queue.status', Queue::STATUS_WAITING)
                ->where('justRegistered', true)
            );

        // 8. Admin logs back in and sees incoming queue on dashboard & queue management
        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistics.total', 1)
                ->where('statistics.waiting', 1)
                ->where('queues.0.queue_number', 'A001')
            );

        // 9. Admin calls customer (waiting -> called)
        $this->post(route('admin.queues.call', $queue))->assertRedirect();
        $this->assertSame(Queue::STATUS_CALLED, $queue->fresh()->status);

        // 10. Admin starts serving (called -> serving)
        $this->post(route('admin.queues.serve', $queue))->assertRedirect();
        $this->assertSame(Queue::STATUS_SERVING, $queue->fresh()->status);

        // 11. Admin completes service (serving -> completed)
        $this->post(route('admin.queues.complete', $queue))->assertRedirect();
        $this->assertSame(Queue::STATUS_COMPLETED, $queue->fresh()->status);

        // 12. Customer sees completed status via polling & tracking page
        auth()->logout();
        $this->getJson(route('customer.queue.status', $queue->access_token))
            ->assertOk()
            ->assertJsonPath('status', Queue::STATUS_COMPLETED);

        // 13. Visit history is permanently saved in customer private history & admin history
        $this->get(route('customer.queue.history', $queue->access_token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Customer/History')
                ->where('data.total_visits', 1)
                ->has('data.history', 1)
            );

        $this->actingAs($admin)
            ->get(route('admin.history.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/History/Index')
                ->has('history.data', 1)
                ->where('history.data.0.queue_number', 'A001')
                ->where('history.data.0.status', Queue::STATUS_COMPLETED)
            );
    }

    public function test_database_unique_constraints_indexes_and_transaction_rollback_integrity(): void
    {
        $setting = BarbershopSetting::factory()->create(['is_open' => true]);

        // Verify InnoDB engine across all 5 domain tables
        $tables = DB::select(
            "SELECT TABLE_NAME, ENGINE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('users','customers','queues','queue_counters','barbershop_settings')"
        );
        $this->assertCount(5, $tables);
        foreach ($tables as $tbl) {
            $this->assertSame('InnoDB', $tbl->ENGINE, "Table {$tbl->TABLE_NAME} must use InnoDB.");
        }

        // Verify unique constraint on customers.whatsapp prevents duplicate customer rows even via +62 format
        Customer::query()->create([
            'name' => 'Pelanggan Asli',
            'whatsapp' => '081233334444',
        ]);

        $exceptionThrown = false;
        try {
            Customer::query()->create([
                'name' => 'Duplikat Pelanggan',
                'whatsapp' => '+6281233334444',
            ]);
        } catch (QueryException) {
            $exceptionThrown = true;
        }
        $this->assertTrue($exceptionThrown, 'Unique constraint on customers.whatsapp must block duplicate WhatsApp.');

        // Verify failed duplicate active registration rolls back without wasting queue counter numbers
        $this->postJson(route('customer.register.store', $setting->qr_token), [
            'name' => 'Pelanggan Asli',
            'whatsapp' => '081233334444',
        ])->assertCreated();

        $this->assertSame(1, QueueCounter::query()->firstOrFail()->last_number);

        $this->postJson(route('customer.register.store', $setting->qr_token), [
            'name' => 'Pelanggan Asli',
            'whatsapp' => '081233334444',
        ])->assertStatus(422);

        // Counter remains 1 (not incremented to 2 on failed attempt)
        $this->assertSame(1, QueueCounter::query()->firstOrFail()->last_number);
    }

    public function test_security_csrf_xss_sqli_wildcard_and_login_brute_force_protection(): void
    {
        $setting = BarbershopSetting::factory()->create(['is_open' => true]);
        $admin = User::factory()->create([
            'email' => 'secadmin@kuproycut.test',
            'password' => Hash::make('StrongPass123!'),
        ]);

        // 1. XSS Sanitization: HTML/script tags stripped before validation/storage
        $this->postJson(route('customer.register.store', $setting->qr_token), [
            'name' => '<img src=x onerror=alert(1)>',
            'whatsapp' => '081266661111',
        ])->assertStatus(422); // becomes empty string -> rejected!

        $this->postJson(route('customer.register.store', $setting->qr_token), [
            'name' => '<b>Andi</b> <script>evil()</script>Pratama',
            'whatsapp' => '081266662222',
            'address' => '<svg onload=alert(1)>Jl. Merdeka 45',
        ])->assertCreated();

        $sanitizedCustomer = Customer::query()->where('whatsapp', '081266662222')->firstOrFail();
        $this->assertStringNotContainsString('<', $sanitizedCustomer->name);
        $this->assertStringNotContainsString('<', (string) $sanitizedCustomer->address);

        // 2. SQL Injection & LIKE wildcard escaping
        $this->actingAs($admin);
        $this->get(route('admin.customers.index', ['search' => "' OR '1'='1; DROP TABLE queues;--"]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('customers.data', 0));

        // Searching literal '%' must NOT match customers that have no '%' in name/whatsapp
        $this->get(route('admin.customers.index', ['search' => '%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('customers.data', 0));

        auth()->logout();

        // 3. Login Brute-Force Rate Limiting (5 failed attempts -> 6th blocked with lockout message)
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson(route('login.store'), [
                'email' => 'secadmin@kuproycut.test',
                'password' => 'WrongPass!',
            ])->assertStatus(422);
        }

        $lockoutResponse = $this->postJson(route('login.store'), [
            'email' => 'secadmin@kuproycut.test',
            'password' => 'StrongPass123!', // even valid password blocked while locked out!
        ]);
        $lockoutResponse->assertStatus(422);
        $this->assertGuest();

        // 4. CSRF Protection: verify real ValidateCsrfToken blocks forged POST without token (HTTP 419)
        $this->enforceRealCsrfVerification();

        $this->post(route('customer.register.store', $setting->qr_token), [
            'name' => 'Forged Request',
            'whatsapp' => '081266669999',
        ])->assertStatus(419);
    }

    public function test_error_handling_for_malformed_queries_expired_inertia_session_and_db_outage(): void
    {
        $admin = User::factory()->create();
        $setting = BarbershopSetting::factory()->create(['is_open' => true]);

        // 1. Malformed query parameters (?date=invalid, array params, invalid status) never cause 500 errors
        $this->actingAs($admin);
        $this->get('/admin/dashboard?date=not-a-valid-date')->assertOk();
        $this->get('/admin/queues?date[]=array&status=invalid_status&search[]=bad')->assertOk();
        $this->get('/admin/customers?date=9999-99-99&search[]=bad')->assertOk();
        $this->get('/admin/history?date=invalid&status[]=bad&search[]=bad')->assertOk();

        // 2. Expired session (419) on an Inertia request redirects gracefully with flash error
        auth()->logout();
        $this->enforceRealCsrfVerification();

        $inertiaExpired = $this->from(route('customer.register', $setting->qr_token))
            ->withHeaders(['X-Inertia' => 'true'])
            ->post(route('customer.register.store', $setting->qr_token), [
                'name' => 'Sesi Habis',
                'whatsapp' => '081244449999',
            ]);

        $inertiaExpired->assertRedirect(route('customer.register', $setting->qr_token));
        $inertiaExpired->assertSessionHas('error');
        $this->flushHeaders();

        // 3. Database unavailable returns clean 503 Service Unavailable without crashing or leaking secrets
        $originalPort = config('database.connections.mysql.port');
        $originalDb = config('database.connections.mysql.database');

        try {
            config([
                'database.connections.mysql.database' => 'db_nonexistent_simulated_outage_999',
            ]);
            DB::purge('mysql');

            $jsonOutage = $this->getJson('/');
            $jsonOutage->assertStatus(503)
                ->assertJsonStructure(['message']);

            $htmlOutage = $this->get('/');
            $htmlOutage->assertStatus(503)
                ->assertSee('Layanan Sedang Tidak Tersedia');
        } finally {
            config([
                'database.connections.mysql.port' => $originalPort,
                'database.connections.mysql.database' => $originalDb,
            ]);
            DB::purge('mysql');
        }
    }

    private function enforceRealCsrfVerification(): void
    {
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app->make(\Illuminate\Contracts\Encryption\Encrypter::class)) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });
    }
}
