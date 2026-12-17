<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateQueueStatusRequest;
use App\Models\Queue;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class QueueManagementController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService
    ) {}

    /**
     * List queues for today (or requested date) with optional status and search filter.
     */
    public function index(Request $request): Response
    {
        $date = QueueService::parseValidDate($request->query('date')) ?? Carbon::today();

        $rawStatus = $request->query('status');
        $cleanStatus = is_string($rawStatus) && in_array($rawStatus, Queue::ALL_STATUSES, true)
            ? $rawStatus
            : null;

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        return Inertia::render('Admin/Queues/Index', [
            'statistics' => $this->queueService->getDailyStatistics($date),
            'queues' => $this->queueService->getQueuesForDate($date, $cleanStatus, $search),
            'filters' => [
                'date' => $date->toDateString(),
                'status' => $cleanStatus ?? '',
                'search' => $search,
            ],
        ]);
    }

    /**
     * Generic validated status transition endpoint.
     */
    public function updateStatus(UpdateQueueStatusRequest $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->transitionStatus(
            $queue,
            (string) $request->validated('status'),
            $request->user()
        );

        return $this->respondWithQueue($request, $updated, 'Status antrean berhasil diperbarui.');
    }

    public function call(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->callQueue($queue, $request->user());

        return $this->respondWithQueue($request, $updated, "Antrean {$updated->queue_number} berhasil dipanggil.");
    }

    public function recall(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->recallQueue($queue, $request->user());

        return $this->respondWithQueue($request, $updated, "Antrean {$updated->queue_number} dipanggil ulang.");
    }

    public function callNext(Request $request): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->callNextWaiting($request->user());

        return $this->respondWithQueue($request, $updated, "Antrean {$updated->queue_number} berhasil dipanggil.");
    }

    public function serve(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->startServing($queue, $request->user());

        return $this->respondWithQueue($request, $updated, "Pelayanan untuk {$updated->queue_number} dimulai.");
    }

    public function complete(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->completeQueue($queue, $request->user());

        return $this->respondWithQueue($request, $updated, "Pelayanan untuk {$updated->queue_number} telah selesai.");
    }

    public function skip(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->skipQueue($queue, $request->user());

        return $this->respondWithQueue($request, $updated, "Antrean {$updated->queue_number} dilewati.");
    }

    public function cancel(Request $request, Queue $queue): RedirectResponse|JsonResponse
    {
        $updated = $this->queueService->cancelQueue($queue, $request->user());

        return $this->respondWithQueue($request, $updated, "Antrean {$updated->queue_number} dibatalkan.");
    }

    private function respondWithQueue(Request $request, Queue $queue, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => $message,
                'queue' => $queue,
            ]);
        }

        return redirect()->back()->with('success', $message);
    }
}
