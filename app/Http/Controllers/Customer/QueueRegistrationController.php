<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreQueueRequest;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as BaseResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class QueueRegistrationController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService
    ) {}

    /**
     * Validate QR token and render customer queue registration page (or 403 InvalidQr view).
     */
    public function create(Request $request, string $qrToken): InertiaResponse|BaseResponse
    {
        try {
            $setting = $this->queueService->verifyQrToken($qrToken);
        } catch (AccessDeniedHttpException $e) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                throw $e;
            }

            return Inertia::render('Customer/InvalidQr', [
                'message' => $e->getMessage(),
            ])->toResponse($request)->setStatusCode(403);
        }

        return Inertia::render('Customer/Register', [
            'qrToken' => $qrToken,
            'barbershop' => [
                'shop_name' => $setting->shop_name,
                'address' => $setting->address,
                'phone' => $setting->phone,
                'opening_time' => $setting->opening_time,
                'closing_time' => $setting->closing_time,
                'is_open' => $setting->isAcceptingQueues(),
            ],
        ]);
    }

    /**
     * Register a new customer queue via validated QR token.
     */
    public function store(StoreQueueRequest $request, string $qrToken): RedirectResponse|JsonResponse
    {
        $queue = $this->queueService->registerQueue($request->validated(), $qrToken);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Pendaftaran antrean berhasil.',
                'queue_number' => $queue->queue_number,
                'access_token' => $queue->access_token,
                'tracking_url' => route('customer.queue.show', $queue->access_token),
            ], 201);
        }

        return redirect()
            ->route('customer.queue.show', $queue->access_token)
            ->with('registered', true)
            ->with('success', "Pendaftaran berhasil! Nomor antrean Anda adalah {$queue->queue_number}.");
    }
}
