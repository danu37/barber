<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'whatsapp',
        'address',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $customer): void {
            if (! empty($customer->whatsapp)) {
                $customer->whatsapp = static::normalizeWhatsapp((string) $customer->whatsapp);
            }
        });
    }

    /**
     * All queue records / visit history belonging to this customer.
     */
    public function queues(): HasMany
    {
        return $this->hasMany(Queue::class, 'customer_id');
    }

    /**
     * Normalize Indonesian WhatsApp number to canonical 08xx / digits format.
     */
    public static function normalizeWhatsapp(string $whatsapp): string
    {
        $digits = preg_replace('/[^0-9+]/', '', trim($whatsapp)) ?? '';

        if (str_starts_with($digits, '+62')) {
            $digits = '0'.substr($digits, 3);
        } elseif (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        } elseif (str_starts_with($digits, '+')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
