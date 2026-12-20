<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarbershopSetting;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class QueueMonitorController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService
    ) {}

    /**
     * Render the dedicated barbershop TV / monitor queue display page.
     */
    public function index(): Response
    {
        $setting = BarbershopSetting::current();

        return Inertia::render('Admin/Monitor', [
            'monitor' => $this->queueService->getMonitorDisplayData(),
            'barbershop' => $setting ? [
                'shop_name' => $setting->shop_name,
                'address' => $setting->address,
                'opening_time' => substr((string) $setting->opening_time, 0, 5),
                'closing_time' => substr((string) $setting->closing_time, 0, 5),
                'is_open' => $setting->isAcceptingQueues(),
            ] : null,
        ]);
    }

    /**
     * Lightweight JSON polling endpoint (every 5 seconds) for the monitor screen.
     */
    public function data(): JsonResponse
    {
        return response()->json(
            $this->queueService->getMonitorDisplayData()
        );
    }
}
