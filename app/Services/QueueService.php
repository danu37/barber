<?php

namespace App\Services;

use App\Models\BarbershopSetting;
use App\Models\Customer;
use App\Models\Queue;
use App\Models\QueueCounter;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class QueueService
{
    /**
     * Validate UUID QR token against the configured barbershop setting.
     */
    public function verifyQrToken(string $qrToken): BarbershopSetting
    {
        $setting = BarbershopSetting::current();

        if (
            ! $setting
            || empty($qrToken)
            || ! Str::isUuid($qrToken)
            || ! hash_equals((string) $setting->qr_token, $qrToken)
        ) {
            throw new AccessDeniedHttpException('QR Code pendaftaran tidak valid atau sudah diperbarui.');
        }

        return $setting;
    }

    /**
     * Register a customer and generate an atomic daily queue number (A001, A002, ...).
     *
     * @param  array{name: string, whatsapp: string, address?: string|null}  $data
     */
    public function registerQueue(array $data, string $qrToken, ?CarbonInterface $date = null): Queue
    {
        $setting = $this->verifyQrToken($qrToken);

        if (! $setting->isAcceptingQueues($date)) {
            throw ValidationException::withMessages([
                'shop' => 'Maaf, pendaftaran antrean sedang ditutup karena barbershop sedang tutup.',
            ]);
        }

        $normalizedWhatsapp = Customer::normalizeWhatsapp($data['whatsapp']);
        $queueDate = ($date ?? Carbon::today())->toDateString();

        // Pre-seed today's counter row in autocommit mode so SELECT ... FOR UPDATE inside
        // the transaction acquires an exclusive row lock without InnoDB insert-gap deadlocks.
        QueueCounter::query()->insertOrIgnore([
            'queue_date' => $queueDate,
            'last_number' => 0,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        return DB::transaction(function () use ($data, $normalizedWhatsapp, $queueDate): Queue {
            $counter = QueueCounter::query()
                ->whereDate('queue_date', $queueDate)
                ->lockForUpdate()
                ->firstOrFail();

            $customer = Customer::query()
                ->where('whatsapp', $normalizedWhatsapp)
                ->lockForUpdate()
                ->first();

            $cleanName = trim($data['name']);
            $cleanAddress = isset($data['address']) && trim((string) $data['address']) !== ''
                ? trim((string) $data['address'])
                : null;

            if ($customer) {
                $updates = ['name' => $cleanName];
                if ($cleanAddress !== null) {
                    $updates['address'] = $cleanAddress;
                }
                $customer->update($updates);
            } else {
                $customer = Customer::query()->create([
                    'name' => $cleanName,
                    'whatsapp' => $normalizedWhatsapp,
                    'address' => $cleanAddress,
                ]);
            }

            $hasActiveQueue = Queue::query()
                ->where('customer_id', $customer->id)
                ->forDate($queueDate)
                ->active()
                ->lockForUpdate()
                ->exists();

            if ($hasActiveQueue) {
                throw ValidationException::withMessages([
                    'whatsapp' => 'Nomor WhatsApp ini masih memiliki antrean aktif pada hari ini.',
                ]);
            }

            $nextNumber = $counter->last_number + 1;
            $counter->update(['last_number' => $nextNumber]);

            $queue = Queue::query()->create([
                'customer_id' => $customer->id,
                'queue_number' => $this->formatQueueNumber($nextNumber),
                'queue_date' => $queueDate,
                'status' => Queue::STATUS_WAITING,
                'access_token' => (string) Str::uuid(),
            ]);

            return $queue->load('customer');
        }, 3);
    }

    /**
     * Format sequential daily integer into queue code (e.g. 1 -> A001).
     */
    public function formatQueueNumber(int $number): string
    {
        return sprintf('A%03d', $number);
    }

    /**
     * Transition a queue status with strict validation and single-barber concurrency checks.
     */
    public function transitionStatus(Queue $queue, string $targetStatus, ?User $admin = null): Queue
    {
        return DB::transaction(function () use ($queue, $targetStatus, $admin): Queue {
            $lockedQueue = Queue::query()
                ->whereKey($queue->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedQueue->canTransitionTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'status' => sprintf(
                        'Perubahan status dari "%s" ke "%s" tidak diizinkan.',
                        $lockedQueue->status,
                        $targetStatus
                    ),
                ]);
            }

            if ($targetStatus === Queue::STATUS_SERVING) {
                $activeServingExists = Queue::query()
                    ->where('status', Queue::STATUS_SERVING)
                    ->whereKeyNot($lockedQueue->getKey())
                    ->lockForUpdate()
                    ->exists();

                if ($activeServingExists) {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya satu pelanggan yang dapat dilayani pada satu waktu. Selesaikan pelayanan aktif terlebih dahulu.',
                    ]);
                }
            }

            $now = Carbon::now();
            $attributes = ['status' => $targetStatus];

            switch ($targetStatus) {
                case Queue::STATUS_CALLED:
                    $attributes['called_at'] = $now;
                    $attributes['called_by'] = $admin?->id;
                    break;

                case Queue::STATUS_SERVING:
                    $attributes['started_at'] = $now;
                    break;

                case Queue::STATUS_COMPLETED:
                    $attributes['completed_at'] = $now;
                    $attributes['completed_by'] = $admin?->id;
                    break;

                case Queue::STATUS_CANCELLED:
                    $attributes['cancelled_at'] = $now;
                    break;

                case Queue::STATUS_SKIPPED:
                    break;
            }

            $lockedQueue->update($attributes);

            return $lockedQueue->fresh(['customer', 'calledBy', 'completedBy']);
        }, 3);
    }

    public function callQueue(Queue $queue, User $admin): Queue
    {
        return $this->transitionStatus($queue, Queue::STATUS_CALLED, $admin);
    }

    /**
     * Re-announce an already-called queue by refreshing its called_at timestamp.
     */
    public function recallQueue(Queue $queue, User $admin): Queue
    {
        return DB::transaction(function () use ($queue, $admin): Queue {
            $lockedQueue = Queue::query()
                ->whereKey($queue->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedQueue->status !== Queue::STATUS_CALLED) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya antrean berstatus dipanggil yang dapat dipanggil ulang.',
                ]);
            }

            $lockedQueue->update([
                'called_at' => Carbon::now(),
                'called_by' => $admin->id,
            ]);

            return $lockedQueue->fresh(['customer', 'calledBy', 'completedBy']);
        }, 3);
    }

    public function startServing(Queue $queue, User $admin): Queue
    {
        return $this->transitionStatus($queue, Queue::STATUS_SERVING, $admin);
    }

    public function completeQueue(Queue $queue, User $admin): Queue
    {
        return $this->transitionStatus($queue, Queue::STATUS_COMPLETED, $admin);
    }

    public function skipQueue(Queue $queue, User $admin): Queue
    {
        return $this->transitionStatus($queue, Queue::STATUS_SKIPPED, $admin);
    }

    public function cancelQueue(Queue $queue, ?User $admin = null): Queue
    {
        return $this->transitionStatus($queue, Queue::STATUS_CANCELLED, $admin);
    }

    /**
     * Atomically lock and call the earliest waiting queue for the given date.
     */
    public function callNextWaiting(User $admin, ?CarbonInterface $date = null): Queue
    {
        $queueDate = ($date ?? Carbon::today())->toDateString();

        return DB::transaction(function () use ($admin, $queueDate): Queue {
            $nextWaiting = Queue::query()
                ->forDate($queueDate)
                ->where('status', Queue::STATUS_WAITING)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $nextWaiting) {
                throw ValidationException::withMessages([
                    'queue' => 'Tidak ada antrean menunggu untuk dipanggil.',
                ]);
            }

            return $this->callQueue($nextWaiting, $admin);
        }, 3);
    }

    /**
     * Find queue strictly by UUID access token (anti-IDOR).
     */
    public function findByAccessToken(string $accessToken): Queue
    {
        if (! Str::isUuid($accessToken)) {
            abort(404);
        }

        return Queue::query()
            ->with('customer')
            ->where('access_token', $accessToken)
            ->firstOrFail();
    }

    /**
     * Build privacy-safe tracking payload for customer view and lightweight 5-second polling.
     * Never selects or exposes customer WhatsApp, customer address, or barbershop qr_token.
     */
    public function getTrackingData(string $accessToken, bool $pollingOnly = false): array
    {
        if (! Str::isUuid($accessToken)) {
            abort(404);
        }

        $queue = Queue::query()
            ->select([
                'id',
                'customer_id',
                'queue_number',
                'queue_date',
                'status',
                'access_token',
                'called_at',
                'started_at',
                'completed_at',
                'cancelled_at',
            ])
            ->with(['customer:id,name'])
            ->where('access_token', $accessToken)
            ->firstOrFail();

        $queueDate = $queue->queue_date->toDateString();

        $currentlyServingNumber = Queue::query()
            ->forDate($queueDate)
            ->where('status', Queue::STATUS_SERVING)
            ->value('queue_number');

        $queuesAhead = $this->calculateQueuesAhead($queue, $queueDate);
        $durationStats = $this->calculateHistoricalServiceStats();

        $isWaitingForTurn = in_array($queue->status, [Queue::STATUS_WAITING, Queue::STATUS_CALLED], true);
        $estimatedWaitMinutes = $isWaitingForTurn
            ? $queuesAhead * $durationStats['average_service_minutes']
            : 0;

        $payload = [
            'queue_number' => $queue->queue_number,
            'customer_name' => $queue->customer->name,
            'status' => $queue->status,
            'currently_serving_number' => $currentlyServingNumber,
            'queues_ahead' => $queuesAhead,
            'estimated_wait_minutes' => $estimatedWaitMinutes,
            'average_service_minutes' => $durationStats['average_service_minutes'],
            'has_historical_average' => $durationStats['has_historical_average'],
            'historical_sample_count' => $durationStats['sample_count'],
            'estimation_basis' => $durationStats['estimation_basis'],
            'last_updated' => Carbon::now()->format('H:i:s'),
        ];

        if ($pollingOnly) {
            return $payload;
        }

        $setting = BarbershopSetting::query()
            ->select(['shop_name', 'address', 'phone', 'opening_time', 'closing_time', 'is_open'])
            ->first();

        return [
            ...$payload,
            'queue_date' => $queueDate,
            'access_token' => $queue->access_token,
            'barbershop' => $setting ? [
                'shop_name' => $setting->shop_name,
                'address' => $setting->address,
                'phone' => $setting->phone,
                'opening_time' => substr((string) $setting->opening_time, 0, 5),
                'closing_time' => substr((string) $setting->closing_time, 0, 5),
                'is_open' => (bool) $setting->is_open,
            ] : null,
            'called_at' => $queue->called_at?->toIso8601String(),
            'started_at' => $queue->started_at?->toIso8601String(),
            'completed_at' => $queue->completed_at?->toIso8601String(),
            'cancelled_at' => $queue->cancelled_at?->toIso8601String(),
        ];
    }

    /**
     * Count active queues ahead of the customer on the same day.
     * Queues with status completed, skipped, or cancelled are excluded.
     */
    public function calculateQueuesAhead(Queue $queue, ?string $queueDate = null): int
    {
        if (! in_array($queue->status, [Queue::STATUS_WAITING, Queue::STATUS_CALLED], true)) {
            return 0;
        }

        $date = $queueDate ?? $queue->queue_date->toDateString();

        if ($queue->status === Queue::STATUS_CALLED) {
            return Queue::query()
                ->forDate($date)
                ->where('status', Queue::STATUS_SERVING)
                ->whereKeyNot($queue->getKey())
                ->count();
        }

        // For a waiting customer: count any active serving/called queue plus earlier waiting queues by daily order
        return Queue::query()
            ->forDate($date)
            ->whereKeyNot($queue->getKey())
            ->where(function ($query) use ($queue): void {
                $query->whereIn('status', [Queue::STATUS_SERVING, Queue::STATUS_CALLED])
                    ->orWhere(function ($subQuery) use ($queue): void {
                        $subQuery->where('status', Queue::STATUS_WAITING)
                            ->where('id', '<', $queue->id);
                    });
            })
            ->count();
    }

    /**
     * Compute average service duration from completed historical haircuts (started_at -> completed_at).
     *
     * @return array{average_service_minutes: int, has_historical_average: bool, sample_count: int, estimation_basis: string}
     */
    public function calculateHistoricalServiceStats(): array
    {
        $completedSamples = Queue::query()
            ->select(['started_at', 'completed_at'])
            ->where('status', Queue::STATUS_COMPLETED)
            ->whereNotNull('started_at')
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->limit(30)
            ->get();

        $validDurationsInMinutes = [];
        foreach ($completedSamples as $sample) {
            if (! $sample->started_at || ! $sample->completed_at) {
                continue;
            }

            $seconds = $sample->started_at->diffInSeconds($sample->completed_at, false);
            // Accept realistic service durations between 1 minute and 3 hours
            if ($seconds >= 60 && $seconds <= 10800) {
                $validDurationsInMinutes[] = $seconds / 60;
            }
        }

        $sampleCount = count($validDurationsInMinutes);
        $minSamples = max(1, (int) config('barbershop.min_historical_samples', 2));

        if ($sampleCount >= $minSamples) {
            $averageMinutes = max(1, (int) round(array_sum($validDurationsInMinutes) / $sampleCount));

            return [
                'average_service_minutes' => $averageMinutes,
                'has_historical_average' => true,
                'sample_count' => $sampleCount,
                'estimation_basis' => 'historical',
            ];
        }

        return [
            'average_service_minutes' => (int) config('barbershop.estimated_minutes_per_customer', 15),
            'has_historical_average' => false,
            'sample_count' => $sampleCount,
            'estimation_basis' => 'fallback_estimate',
        ];
    }

    /**
     * Build private customer visit history via a valid queue access token (masks sensitive PII).
     */
    public function getCustomerHistoryByToken(string $accessToken): array
    {
        $queue = $this->findByAccessToken($accessToken);
        $customer = $queue->customer;

        $history = Queue::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('queue_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Queue $item): array => [
                'queue_number' => $item->queue_number,
                'queue_date' => $item->queue_date->toDateString(),
                'status' => $item->status,
                'completed_at' => $item->completed_at?->toIso8601String(),
                'created_at' => $item->created_at?->toIso8601String(),
            ]);

        return [
            'customer_name' => $customer->name,
            'masked_whatsapp' => $this->maskWhatsapp($customer->whatsapp),
            'total_visits' => $history->where('status', Queue::STATUS_COMPLETED)->count(),
            'history' => $history->values()->all(),
        ];
    }

    /**
     * Daily summary statistics for Admin Dashboard.
     */
    public function getDailyStatistics(?CarbonInterface $date = null): array
    {
        $queueDate = ($date ?? Carbon::today())->toDateString();

        $counts = Queue::query()
            ->forDate($queueDate)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $waiting = (int) ($counts[Queue::STATUS_WAITING] ?? 0);
        $called = (int) ($counts[Queue::STATUS_CALLED] ?? 0);
        $serving = (int) ($counts[Queue::STATUS_SERVING] ?? 0);
        $completed = (int) ($counts[Queue::STATUS_COMPLETED] ?? 0);
        $skipped = (int) ($counts[Queue::STATUS_SKIPPED] ?? 0);
        $cancelled = (int) ($counts[Queue::STATUS_CANCELLED] ?? 0);

        $currentServing = Queue::query()
            ->with('customer')
            ->forDate($queueDate)
            ->where('status', Queue::STATUS_SERVING)
            ->first();

        return [
            'date' => $queueDate,
            'total' => $waiting + $called + $serving + $completed + $skipped + $cancelled,
            'waiting' => $waiting,
            'called' => $called,
            'serving' => $serving,
            'completed' => $completed,
            'skipped' => $skipped,
            'cancelled' => $cancelled,
            'current_serving' => $currentServing,
        ];
    }

    /**
     * Get ordered queue list for a specific date with optional status and escaped name/number search.
     */
    public function getQueuesForDate(
        ?CarbonInterface $date = null,
        ?string $status = null,
        ?string $search = null
    ): Collection {
        $queueDate = ($date ?? Carbon::today())->toDateString();
        $cleanSearch = trim((string) $search);
        $escapedSearch = self::escapeLike($cleanSearch);

        return Queue::query()
            ->with(['customer', 'calledBy', 'completedBy'])
            ->forDate($queueDate)
            ->when(
                $status && in_array($status, Queue::ALL_STATUSES, true),
                fn ($query) => $query->where('status', $status)
            )
            ->when($cleanSearch !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($subQuery) use ($escapedSearch): void {
                    $subQuery->where('queue_number', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($escapedSearch): void {
                            $customerQuery->where('name', 'like', "%{$escapedSearch}%");
                        });
                });
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Safely parse a Y-m-d date string, returning null if malformed.
     */
    public static function parseValidDate(mixed $input): ?Carbon
    {
        if (! is_string($input) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($input))) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', trim($input));

            return $parsed && $parsed->format('Y-m-d') === trim($input) ? $parsed : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Escape MySQL LIKE wildcards (%, _, \) to prevent unintended wildcard expansion.
     */
    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /**
     * Regenerate barbershop QR token so old printed/shared links are invalidated.
     */
    public function regenerateQrToken(BarbershopSetting $setting): BarbershopSetting
    {
        $setting->update([
            'qr_token' => (string) Str::uuid(),
        ]);

        return $setting->fresh();
    }

    /**
     * Build privacy-safe live display board data for the barbershop TV / monitor screen.
     * Strictly omits customer WhatsApp numbers and addresses since the screen is visible to visitors.
     */
    public function getMonitorDisplayData(?CarbonInterface $date = null): array
    {
        $queueDate = ($date ?? Carbon::today())->toDateString();

        $queues = Queue::query()
            ->select([
                'id',
                'customer_id',
                'queue_number',
                'queue_date',
                'status',
                'called_at',
                'started_at',
                'completed_at',
                'created_at',
            ])
            ->with(['customer:id,name'])
            ->forDate($queueDate)
            ->whereIn('status', [
                Queue::STATUS_SERVING,
                Queue::STATUS_CALLED,
                Queue::STATUS_WAITING,
                Queue::STATUS_COMPLETED,
            ])
            ->orderBy('id')
            ->get();

        $servingModel = $queues->firstWhere('status', Queue::STATUS_SERVING);

        $calledList = $queues
            ->where('status', Queue::STATUS_CALLED)
            ->sortByDesc('called_at')
            ->values()
            ->map(fn (Queue $q): array => [
                'id' => $q->id,
                'queue_number' => $q->queue_number,
                'customer_name' => $q->customer?->name ?? '-',
                'status' => $q->status,
                'called_time' => $q->called_at?->format('H:i'),
                'called_timestamp' => $q->called_at?->getTimestamp() ?? 0,
            ])
            ->all();

        $waitingList = $queues
            ->where('status', Queue::STATUS_WAITING)
            ->values()
            ->map(fn (Queue $q): array => [
                'id' => $q->id,
                'queue_number' => $q->queue_number,
                'customer_name' => $q->customer?->name ?? '-',
                'status' => $q->status,
                'registered_time' => $q->created_at?->format('H:i'),
            ])
            ->all();

        $boardQueues = $queues
            ->whereIn('status', [Queue::STATUS_CALLED, Queue::STATUS_WAITING])
            ->sortBy(fn (Queue $q): int => ($q->status === Queue::STATUS_CALLED ? 0 : 100000) + $q->id)
            ->values()
            ->map(fn (Queue $q): array => [
                'id' => $q->id,
                'queue_number' => $q->queue_number,
                'customer_name' => $q->customer?->name ?? '-',
                'status' => $q->status,
                'time' => ($q->called_at ?? $q->created_at)?->format('H:i'),
            ])
            ->all();

        return [
            'date' => $queueDate,
            'current_serving' => $servingModel ? [
                'id' => $servingModel->id,
                'queue_number' => $servingModel->queue_number,
                'customer_name' => $servingModel->customer?->name ?? '-',
                'started_time' => $servingModel->started_at?->format('H:i'),
            ] : null,
            'called_queues' => $calledList,
            'waiting_queues' => $waitingList,
            'board_queues' => $boardQueues,
            'summary' => [
                'waiting' => count($waitingList),
                'called' => count($calledList),
                'serving' => $servingModel ? 1 : 0,
                'completed' => $queues->where('status', Queue::STATUS_COMPLETED)->count(),
            ],
            'last_updated' => Carbon::now()->format('H:i:s'),
        ];
    }

    private function maskWhatsapp(string $whatsapp): string
    {
        $length = strlen($whatsapp);
        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        return substr($whatsapp, 0, 4).str_repeat('*', $length - 7).substr($whatsapp, -3);
    }
}
