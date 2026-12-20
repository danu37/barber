<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\Customer;
use App\Models\Queue;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseSchemaAndRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'email', 'password', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('customers', [
            'id', 'name', 'whatsapp', 'address', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('queues', [
            'id', 'customer_id', 'queue_number', 'queue_date', 'status',
            'access_token', 'called_at', 'started_at', 'completed_at',
            'cancelled_at', 'called_by', 'completed_by', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('queue_counters', [
            'id', 'queue_date', 'last_number', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('barbershop_settings', [
            'id', 'shop_name', 'address', 'phone', 'opening_time',
            'closing_time', 'qr_token', 'is_open', 'created_at', 'updated_at',
        ]));
    }

    public function test_eloquent_relationships_work_properly(): void
    {
        $callerAdmin = User::factory()->create();
        $completerAdmin = User::factory()->create();
        $customer = Customer::factory()->create();

        $queue = Queue::factory()->create([
            'customer_id' => $customer->id,
            'called_by' => $callerAdmin->id,
            'completed_by' => $completerAdmin->id,
        ]);

        $this->assertTrue($queue->customer->is($customer));
        $this->assertTrue($customer->queues->contains($queue));
        $this->assertTrue($queue->calledBy->is($callerAdmin));
        $this->assertTrue($queue->completedBy->is($completerAdmin));
        $this->assertTrue($callerAdmin->calledQueues->contains($queue));
        $this->assertTrue($completerAdmin->completedQueues->contains($queue));
    }

    public function test_queue_number_is_unique_per_date_but_reusable_on_different_dates(): void
    {
        $customer = Customer::factory()->create();

        Queue::factory()->create([
            'customer_id' => $customer->id,
            'queue_number' => 'A001',
            'queue_date' => '2026-12-16',
        ]);

        // Same queue number on a different date is valid
        $nextDayQueue = Queue::factory()->create([
            'customer_id' => $customer->id,
            'queue_number' => 'A001',
            'queue_date' => '2026-12-17',
        ]);
        $this->assertDatabaseHas('queues', ['id' => $nextDayQueue->id]);

        // Duplicate queue number on the same date violates unique constraint
        $this->expectException(QueryException::class);
        Queue::factory()->create([
            'customer_id' => $customer->id,
            'queue_number' => 'A001',
            'queue_date' => '2026-12-16',
        ]);
    }

    public function test_access_token_must_be_unique(): void
    {
        $sharedToken = (string) Str::uuid();

        Queue::factory()->create(['access_token' => $sharedToken]);

        $this->expectException(QueryException::class);
        Queue::factory()->create(['access_token' => $sharedToken]);
    }

    public function test_foreign_key_constraints_protect_history_and_handle_admin_deletion(): void
    {
        $admin = User::factory()->create();
        $customer = Customer::factory()->create();
        $queue = Queue::factory()->create([
            'customer_id' => $customer->id,
            'called_by' => $admin->id,
            'completed_by' => $admin->id,
        ]);

        // Deleting admin sets called_by and completed_by to null without losing queue history
        $admin->delete();
        $queue->refresh();
        $this->assertNull($queue->called_by);
        $this->assertNull($queue->completed_by);

        // Deleting customer who has queue history is restricted by foreign key
        $this->expectException(QueryException::class);
        $customer->delete();
    }

    public function test_database_seeder_creates_initial_admin_and_barbershop_setting(): void
    {
        config([
            'barbershop.admin.email' => 'owner@kuproycut.test',
            'barbershop.admin.password' => 'SecureTestPass123!',
        ]);

        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'owner@kuproycut.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue(Hash::check('SecureTestPass123!', $admin->password));

        $setting = BarbershopSetting::current();
        $this->assertNotNull($setting);
        $this->assertTrue(Str::isUuid($setting->qr_token));
    }
}
