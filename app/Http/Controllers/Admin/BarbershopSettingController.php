<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBarbershopSettingRequest;
use App\Models\BarbershopSetting;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BarbershopSettingController extends Controller
{
    public function __construct(
        private readonly QueueService $queueService
    ) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/Settings/Edit', [
            'setting' => BarbershopSetting::current(),
        ]);
    }

    public function update(UpdateBarbershopSettingRequest $request): RedirectResponse|JsonResponse
    {
        $setting = BarbershopSetting::current() ?? new BarbershopSetting();
        $setting->fill($request->validated());
        $setting->save();

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Pengaturan barbershop berhasil disimpan.',
                'setting' => $setting,
            ]);
        }

        return redirect()->back()->with('success', 'Pengaturan barbershop berhasil disimpan.');
    }

    public function qrCode(): Response
    {
        $setting = BarbershopSetting::current();

        if (! $setting) {
            abort(404, 'Konfigurasi barbershop belum tersedia.');
        }

        return Inertia::render('Admin/Settings/QrCode', [
            'setting' => $setting,
            'registrationUrl' => $setting->registrationUrl(),
            'qrSvg' => $setting->generateQrSvg(240, 1),
        ]);
    }

    /**
     * Download the active barbershop QR Code as a high-resolution SVG file.
     */
    public function downloadQr(): HttpResponse
    {
        $setting = BarbershopSetting::current();

        if (! $setting) {
            abort(404, 'Konfigurasi barbershop belum tersedia.');
        }

        $qrSvg = $setting->generateQrSvg(512, 2);

        $slug = Str::slug($setting->shop_name ?: 'kuproycut');
        $filename = "qrcode-{$slug}.svg";

        return response($qrSvg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function regenerateQr(Request $request): RedirectResponse|JsonResponse
    {
        $setting = BarbershopSetting::current();

        if (! $setting) {
            abort(404, 'Konfigurasi barbershop belum tersedia.');
        }

        $updated = $this->queueService->regenerateQrToken($setting);

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'QR Code barbershop berhasil diperbarui.',
                'qr_token' => $updated->qr_token,
                'registration_url' => $updated->registrationUrl(),
            ]);
        }

        return redirect()->back()->with('success', 'Token QR Code barbershop berhasil diperbarui.');
    }
}
