<?php

namespace App\Http\Middleware;

use App\Models\BarbershopSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $setting = null;
        $user = null;

        try {
            $setting = BarbershopSetting::current();
            $user = $request->user();
        } catch (\Throwable) {
            // Gracefully degrade shared props if database is temporarily unavailable
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ] : null,
            ],
            'barbershopGlobal' => $setting ? [
                'shop_name' => $setting->shop_name,
                'is_open' => $setting->isAcceptingQueues(),
                'opening_time' => substr((string) $setting->opening_time, 0, 5),
                'closing_time' => substr((string) $setting->closing_time, 0, 5),
            ] : null,
            'flash' => [
                'success' => fn () => $request->hasSession() ? $request->session()->get('success') : null,
                'error' => fn () => $request->hasSession() ? $request->session()->get('error') : null,
                'registered' => fn () => $request->hasSession() ? (bool) $request->session()->get('registered', false) : false,
            ],
        ];
    }
}
