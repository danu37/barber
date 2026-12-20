<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Queue;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    /**
     * Display historical queue / haircut records with customer search and date/status filters.
     */
    public function index(Request $request): Response
    {
        $parsedDate = QueueService::parseValidDate($request->query('date'));
        $cleanDate = $parsedDate ? $parsedDate->toDateString() : '';

        $rawStatus = $request->query('status');
        $cleanStatus = is_string($rawStatus) && in_array($rawStatus, Queue::ALL_STATUSES, true)
            ? $rawStatus
            : '';

        $rawSearch = $request->query('search');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $history = Queue::query()
            ->with(['customer:id,name,whatsapp,address', 'calledBy:id,name', 'completedBy:id,name'])
            ->when($cleanDate !== '', fn ($q) => $q->whereDate('queue_date', $cleanDate))
            ->when($cleanStatus !== '', fn ($q) => $q->where('status', $cleanStatus))
            ->when($search !== '', function ($q) use ($search): void {
                $escapedSearch = QueueService::escapeLike($search);
                $normalizedWa = Customer::normalizeWhatsapp($search);
                $escapedNormalizedWa = QueueService::escapeLike($normalizedWa);

                $q->where(function ($subQuery) use ($escapedSearch, $normalizedWa, $escapedNormalizedWa, $search): void {
                    $subQuery->where('queue_number', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('customer', function ($cq) use ($escapedSearch, $normalizedWa, $escapedNormalizedWa, $search): void {
                            $cq->where('name', 'like', "%{$escapedSearch}%")
                                ->orWhere('whatsapp', 'like', "%{$escapedSearch}%");

                            if ($normalizedWa !== '' && $normalizedWa !== $search) {
                                $cq->orWhere('whatsapp', 'like', "%{$escapedNormalizedWa}%");
                            }
                        });
                });
            })
            ->orderByDesc('queue_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/History/Index', [
            'history' => $history,
            'filters' => [
                'date' => $cleanDate,
                'status' => $cleanStatus,
                'search' => $search,
            ],
        ]);
    }
}
