<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Queue;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * List customers with visit counts, last visit date, search, and visit date filter.
     */
    public function index(Request $request): Response
    {
        $rawSearch  = $request->query('search');
        $search     = is_string($rawSearch) ? trim($rawSearch) : '';
        $parsedDate = QueueService::parseValidDate($request->query('date'));
        $date       = $parsedDate ? $parsedDate->toDateString() : '';

        $customers = Customer::query()
            ->withCount([
                'queues',
                'queues as completed_visits_count' => fn($query) => $query->where('status', Queue::STATUS_COMPLETED),
            ])
            ->withMax('queues as last_visit_date', 'queue_date')
            ->when($search !== '', function ($query) use ($search): void {
                $escapedSearch       = QueueService::escapeLike($search);
                $normalizedWa        = Customer::normalizeWhatsapp($search);
                $escapedNormalizedWa = QueueService::escapeLike($normalizedWa);

                $query->where(function ($subQuery) use ($escapedSearch, $normalizedWa, $escapedNormalizedWa, $search): void {
                    $subQuery->where('name', 'like', "%{$escapedSearch}%")
                        ->orWhere('whatsapp', 'like', "%{$escapedSearch}%");

                    if ($normalizedWa !== '' && $normalizedWa !== $search) {
                        $subQuery->orWhere('whatsapp', 'like', "%{$escapedNormalizedWa}%");
                    }
                });
            })
            ->when($date !== '', function ($query) use ($date): void {
                $query->whereHas('queues', fn($q) => $q->whereDate('queue_date', $date));
            })
            ->orderByRaw('"last_visit_date" DESC NULLS LAST')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Customers/Index', [
            'customers' => $customers,
            'filters'   => [
                'search' => $search,
                'date'   => $date,
            ],
        ]);
    }

    /**
     * Show a single customer with summary metrics, date/status filters, and visit history list.
     */
    public function show(Request $request, Customer $customer): Response
    {
        $parsedDate = QueueService::parseValidDate($request->query('date'));
        $date       = $parsedDate ? $parsedDate->toDateString() : '';

        $rawStatus = $request->query('status');
        $status    = is_string($rawStatus) && in_array($rawStatus, Queue::ALL_STATUSES, true)
            ? $rawStatus
            : '';

        $totalQueues          = $customer->queues()->count();
        $completedVisitsCount = $customer->queues()
            ->where('status', Queue::STATUS_COMPLETED)
            ->count();
        $rawLastVisit  = $customer->queues()->max('queue_date');
        $lastVisitDate = $rawLastVisit ? Carbon::parse($rawLastVisit)->toDateString() : null;

        $queues = $customer->queues()
            ->with(['calledBy:id,name', 'completedBy:id,name'])
            ->when($date !== '', fn($query) => $query->whereDate('queue_date', $date))
            ->when($status !== '', fn($query) => $query->where('status', $status))
            ->orderByDesc('queue_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Queue $queue): array {
                $durationMinutes = null;
                if ($queue->started_at && $queue->completed_at && $queue->completed_at->greaterThan($queue->started_at)) {
                    $durationMinutes = (int) round($queue->started_at->diffInSeconds($queue->completed_at) / 60);
                }

                return [
                    'id'               => $queue->id,
                    'queue_number'     => $queue->queue_number,
                    'queue_date'       => $queue->queue_date->toDateString(),
                    'status'           => $queue->status,
                    'created_at'       => $queue->created_at?->toIso8601String(),
                    'called_at'        => $queue->called_at?->toIso8601String(),
                    'started_at'       => $queue->started_at?->toIso8601String(),
                    'completed_at'     => $queue->completed_at?->toIso8601String(),
                    'cancelled_at'     => $queue->cancelled_at?->toIso8601String(),
                    'duration_minutes' => $durationMinutes,
                    'called_by'        => $queue->calledBy ? ['id' => $queue->calledBy->id, 'name' => $queue->calledBy->name] : null,
                    'completed_by'     => $queue->completedBy ? ['id' => $queue->completedBy->id, 'name' => $queue->completedBy->name] : null,
                ];
            });

        return Inertia::render('Admin/Customers/Show', [
            'customer' => [
                'id'                     => $customer->id,
                'name'                   => $customer->name,
                'whatsapp'               => $customer->whatsapp,
                'address'                => $customer->address,
                'queues_count'           => $totalQueues,
                'completed_visits_count' => $completedVisitsCount,
                'last_visit_date'        => $lastVisitDate,
                'queues'                 => $queues->values()->all(),
            ],
            'filters'  => [
                'date'   => $date,
                'status' => $status,
            ],
        ]);
    }
}
