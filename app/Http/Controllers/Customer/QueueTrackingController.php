<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QueueTrackingController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService
    ) {}

    /**
     * Display live tracking page via private UUID access token.
     */
    public function show(Request $request, string $accessToken): Response
    {
        return Inertia::render('Customer/Tracking', [
            'queue' => $this->queueService->getTrackingData($accessToken),
            'justRegistered' => (bool) $request->session()->get('registered', false),
        ]);
    }

    /**
     * Dedicated registration success view for a valid queue UUID access token.
     */
    public function success(string $accessToken): Response
    {
        return Inertia::render('Customer/Success', [
            'queue' => $this->queueService->getTrackingData($accessToken),
        ]);
    }

    /**
     * AJAX polling endpoint (every 5 seconds) returning only minimal real-time queue status fields.
     */
    public function status(string $accessToken): JsonResponse
    {
        return response()->json(
            $this->queueService->getTrackingData($accessToken, pollingOnly: true)
        );
    }

    /**
     * Display private customer visit history via valid queue UUID access token.
     */
    public function history(string $accessToken): Response
    {
        return Inertia::render('Customer/History', [
            'accessToken' => $accessToken,
            'data' => $this->queueService->getCustomerHistoryByToken($accessToken),
        ]);
    }
}
