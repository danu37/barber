<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Queue;
use App\Policies\QueuePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole() && request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        Gate::policy(Queue::class, QueuePolicy::class);

        RateLimiter::for('queue-registration', function (Request $request): array {
            $limits = [
                Limit::perMinute(10)->by('ip:'.$request->ip()),
            ];

            $rawWhatsapp = (string) $request->input('whatsapp', '');
            $normalizedWhatsapp = Customer::normalizeWhatsapp($rawWhatsapp);

            if ($normalizedWhatsapp !== '') {
                $limits[] = Limit::perMinute(5)->by('wa:'.$normalizedWhatsapp.'|'.$request->ip());
            }

            return $limits;
        });

        RateLimiter::for('queue-polling', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
