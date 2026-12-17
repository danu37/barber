<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\BarbershopSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BarbershopSetting extends Model
{
    /** @use HasFactory<BarbershopSettingFactory> */
    use HasFactory;

    protected $fillable = [
        'shop_name',
        'address',
        'phone',
        'opening_time',
        'closing_time',
        'qr_token',
        'is_open',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $setting): void {
            if (empty($setting->qr_token)) {
                $setting->qr_token = (string) Str::uuid();
            }
        });
    }

    /**
     * Retrieve the active singleton setting row.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }

    /**
     * Check whether the given time falls within configured opening and closing hours.
     */
    public function isWithinOperatingHours(?CarbonInterface $now = null): bool
    {
        $now = $now ?? Carbon::now();
        $currentTime = $now->format('H:i:s');

        $open = strlen($this->opening_time) === 5 ? $this->opening_time.':00' : $this->opening_time;
        $close = strlen($this->closing_time) === 5 ? $this->closing_time.':00' : $this->closing_time;

        if ($open <= $close) {
            return $currentTime >= $open && $currentTime <= $close;
        }

        // Overnight schedule (e.g. 18:00 to 02:00)
        return $currentTime >= $open || $currentTime <= $close;
    }

    /**
     * Check whether customer registration is currently open.
     */
    public function isAcceptingQueues(?CarbonInterface $now = null): bool
    {
        if (! $this->is_open) {
            return false;
        }

        if (config('barbershop.enforce_operating_hours', false)) {
            return $this->isWithinOperatingHours($now);
        }

        return true;
    }

    /**
     * Resolve the scannable customer registration URL (supports ngrok/HTTPS tunnels and LAN hosts).
     */
    public function registrationUrl(): string
    {
        if (! app()->runningInConsole()) {
            $requestHost = request()->getHost();
            if (! in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true)) {
                return route('customer.register', $this->qr_token);
            }
        }

        $configuredAppUrl = rtrim((string) config('app.url', ''), '/');
        $isDefaultLocalhost = in_array($configuredAppUrl, ['', 'http://localhost', 'http://127.0.0.1'], true);

        if (! $isDefaultLocalhost && ! app()->runningUnitTests()) {
            return $configuredAppUrl.route('customer.register', $this->qr_token, absolute: false);
        }

        return route('customer.register', $this->qr_token);
    }

    /**
     * Generate SVG QR Code markup pointing to this barbershop's registration URL.
     */
    public function generateQrSvg(int $size = 240, int $margin = 1): string
    {
        return (string) QrCode::format('svg')
            ->size($size)
            ->margin($margin)
            ->color(20, 69, 47)
            ->generate($this->registrationUrl());
    }
}
