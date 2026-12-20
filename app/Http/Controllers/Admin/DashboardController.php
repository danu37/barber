<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarbershopSetting;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService
    ) {}

    /**
     * Display admin daily statistics, operational info, and today's queue summary.
     */
    public function index(Request $request): Response
    {
        $date = QueueService::parseValidDate($request->query('date')) ?? Carbon::today();
        $setting = BarbershopSetting::current();

        return Inertia::render('Admin/Dashboard', [
            'statistics' => $this->queueService->getDailyStatistics($date),
            'queues' => $this->queueService->getQueuesForDate($date),
            'selectedDate' => $date->toDateString(),
            'barbershop' => $setting ? [
                'shop_name' => $setting->shop_name,
                'address' => $setting->address,
                'phone' => $setting->phone,
                'opening_time' => substr((string) $setting->opening_time, 0, 5),
                'closing_time' => substr((string) $setting->closing_time, 0, 5),
                'is_open' => $setting->isAcceptingQueues(),
                'registration_url' => route('customer.register', $setting->qr_token),
            ] : null,
        ]);
    }
}
