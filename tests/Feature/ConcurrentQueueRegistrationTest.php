<?php

namespace Tests\Feature;

use App\Models\BarbershopSetting;
use App\Models\Customer;
use App\Models\Queue;
use App\Models\QueueCounter;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentQueueRegistrationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_simultaneous_parallel_requests_generate_unique_sequential_numbers_without_race_conditions(): void
    {
        $setting = BarbershopSetting::factory()->create(['is_open' => true]);
        $qrToken = $setting->qr_token;

        $workerCode = <<<'PHP'
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $queue = app(App\Services\QueueService::class)->registerQueue([
        'name' => $argv[1],
        'whatsapp' => $argv[2],
    ], $argv[3]);
    echo 'OK:' . $queue->queue_number;
    exit(0);
} catch (Illuminate\Validation\ValidationException $e) {
    echo 'VALIDATION_ERR';
    exit(2);
} catch (Throwable $e) {
    echo 'ERR:' . $e->getMessage();
    exit(1);
}
PHP;

        // 1. Launch 6 distinct customer registrations simultaneously in parallel OS processes
        $processes = [];
        for ($i = 1; $i <= 6; $i++) {
            $proc = new Process(
                [PHP_BINARY, '-r', $workerCode, "Pelanggan {$i}", sprintf('08125555000%d', $i), $qrToken],
                base_path(),
                [
                    'APP_ENV' => 'testing',
                    'DB_CONNECTION' => 'mysql',
                    'DB_DATABASE' => 'db_barberqueue_test',
                ]
            );
            $proc->start();
            $processes[] = $proc;
        }

        $outputs = [];
        foreach ($processes as $proc) {
            $proc->wait();
            $this->assertSame(0, $proc->getExitCode(), 'Worker failed: '.$proc->getOutput().' '.$proc->getErrorOutput());
            $outputs[] = trim($proc->getOutput());
        }

        sort($outputs);
        $this->assertSame([
            'OK:A001',
            'OK:A002',
            'OK:A003',
            'OK:A004',
            'OK:A005',
            'OK:A006',
        ], $outputs);

        $this->assertSame(6, Queue::query()->count());
        $this->assertSame(6, QueueCounter::query()->firstOrFail()->last_number);

        // 2. Launch 4 simultaneous duplicate registrations for the SAME WhatsApp number
        $dupProcesses = [];
        for ($i = 1; $i <= 4; $i++) {
            $proc = new Process(
                [PHP_BINARY, '-r', $workerCode, 'Pelanggan Ganda', '081288889999', $qrToken],
                base_path(),
                [
                    'APP_ENV' => 'testing',
                    'DB_CONNECTION' => 'mysql',
                    'DB_DATABASE' => 'db_barberqueue_test',
                ]
            );
            $proc->start();
            $dupProcesses[] = $proc;
        }

        $successCount = 0;
        $rejectedCount = 0;
        foreach ($dupProcesses as $proc) {
            $proc->wait();
            if ($proc->getExitCode() === 0) {
                $successCount++;
            } elseif ($proc->getExitCode() === 2) {
                $rejectedCount++;
            } else {
                $this->fail('Unexpected concurrent worker error: '.$proc->getOutput().' '.$proc->getErrorOutput());
            }
        }

        $this->assertSame(1, $successCount, 'Exactly one concurrent request for the same WhatsApp must succeed.');
        $this->assertSame(3, $rejectedCount, 'Remaining concurrent duplicate requests must be rejected.');
        $this->assertSame(1, Customer::query()->where('whatsapp', '081288889999')->count());
        $this->assertSame(7, Queue::query()->count());
    }
}
