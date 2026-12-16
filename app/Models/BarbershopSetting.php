<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\BarbershopSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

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
}
