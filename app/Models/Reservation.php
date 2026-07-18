<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'service_id',
        'barber_id',
        'status',
        'payment_method',
        'payment_status',
        'merchant_order_id',
        'payment_reference',
        'payment_url',
        'payment_channel_code',
        'subtotal',
        'fee',
        'total',
        'reserved_at',
        'ends_at',
        'paid_at',
        'gateway_payload',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'reserved_at' => 'datetime',
            'ends_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
