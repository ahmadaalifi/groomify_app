<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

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
            'user_id' => 'integer',
            'service_id' => 'integer',
            'barber_id' => 'integer',
            'subtotal' => 'integer',
            'fee' => 'integer',
            'total' => 'integer',
            'reserved_at' => 'datetime',
            'ends_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function getBookingCodeAttribute(): string
    {
        if (filled($this->merchant_order_id)) {
            return (string) $this->merchant_order_id;
        }

        return 'GRM-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function paymentDeadlineAt(): ?Carbon
    {
        return $this->created_at?->copy()->addMinutes(10);
    }

    public function getServiceFeeAmountAttribute(): int
    {
        return 2000;
    }

    public function getPlatformFeeAmountAttribute(): int
    {
        return (int) ceil(((int) $this->subtotal) * 0.11);
    }

    public function getPlatformFeePercentAttribute(): int
    {
        return 11;
    }

    public function paymentSecondsLeft(?Carbon $currentTime = null): int
    {
        $currentTime ??= Carbon::now(config('app.timezone'));
        $deadline = $this->paymentDeadlineAt();

        if (! $deadline) {
            return 0;
        }

        return max(0, $currentTime->diffInSeconds($deadline, false));
    }

    public function serviceSecondsUntilStart(?Carbon $currentTime = null): int
    {
        $currentTime ??= Carbon::now(config('app.timezone'));

        return max(0, $currentTime->diffInSeconds($this->reserved_at, false));
    }

    public function canContinuePayment(?Carbon $currentTime = null): bool
    {
        return $this->status === 'Menunggu Pembayaran'
            && $this->payment_status === 'Menunggu'
            && $this->paymentSecondsLeft($currentTime) > 0;
    }

    public function canBeCancelledByCustomer(?Carbon $currentTime = null): bool
    {
        return in_array($this->status, ['Menunggu Pembayaran', 'Terkonfirmasi'], true)
            && ($this->payment_status !== 'Lunas' || $this->serviceSecondsUntilStart($currentTime) > 0);
    }

    public function getCapsterAttribute(): ?Barber
    {
        return $this->barber;
    }

    public function isConfirmedOrPaid(): bool
    {
        return $this->payment_status === 'Lunas'
            || in_array($this->status, ['Terkonfirmasi', 'Selesai'], true);
    }

    public function estimatedWaitTime(?Carbon $currentTime = null): ?string
    {
        if (! $this->reserved_at || in_array($this->status, ['Selesai', 'Dibatalkan'], true)) {
            return null;
        }

        $currentTime ??= Carbon::now(config('app.timezone'));

        if ($this->ends_at && $currentTime->gte($this->reserved_at) && $currentTime->lte($this->ends_at)) {
            return 'Waktu layanan tiba';
        }

        $secondsUntilStart = $currentTime->diffInSeconds($this->reserved_at, false);

        if ($secondsUntilStart <= 0) {
            return 'Waktu layanan tiba';
        }

        $days = intdiv($secondsUntilStart, 86400);
        $hours = intdiv($secondsUntilStart % 86400, 3600);
        $minutes = max(1, intdiv($secondsUntilStart % 3600, 60));
        $parts = [];

        if ($days > 0) {
            $parts[] = $days.' Hari';
        }

        if ($hours > 0) {
            $parts[] = $hours.' Jam';
        }

        if ($minutes > 0 || $parts === []) {
            $parts[] = $minutes.' Menit';
        }

        return implode(' ', $parts);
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
