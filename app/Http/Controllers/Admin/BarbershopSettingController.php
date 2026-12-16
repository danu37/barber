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

        $registrationUrl = $this->resolveQrRegistrationUrl($setting->qr_token);

        $qrSvg = (string) QrCode::format('svg')
            ->size(240)
            ->margin(1)
            ->color(20, 69, 47)
            ->generate($registrationUrl);

        return Inertia::render('Admin/Settings/QrCode', [
            'setting' => $setting,
            'registrationUrl' => $registrationUrl,
            'qrSvg' => $qrSvg,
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

        $registrationUrl = $this->resolveQrRegistrationUrl($setting->qr_token);

        $qrSvg = (string) QrCode::format('svg')
            ->size(512)
            ->margin(2)
            ->color(20, 69, 47)
            ->generate($registrationUrl);

        $slug = Str::slug($setting->shop_name ?: 'barberqueue');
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
                'registration_url' => route('customer.register', $updated->qr_token),
            ]);
        }

        return redirect()->back()->with('success', 'Token QR Code barbershop berhasil diperbarui.');
    }

    /**
     * Build external-ready QR registration URL (prefers configured non-localhost APP_URL such as ngrok/HTTPS tunnel).
     */
    private function resolveQrRegistrationUrl(string $qrToken): string
    {
        $configuredAppUrl = rtrim((string) config('app.url', ''), '/');
        $isDefaultLocalhost = in_array($configuredAppUrl, ['', 'http://localhost', 'http://127.0.0.1'], true);

        if (! $isDefaultLocalhost && ! app()->runningUnitTests()) {
            return $configuredAppUrl.route('customer.register', $qrToken, absolute: false);
        }

        return route('customer.register', $qrToken);
    }
}
