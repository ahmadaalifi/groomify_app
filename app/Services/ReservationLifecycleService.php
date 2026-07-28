<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReservationLifecycleService
{
    public function sync(Reservation $reservation, ?Carbon $currentTime = null): Reservation
    {
        $currentTime ??= Carbon::now(config('app.timezone'));
        $updates = [];

        if (
            $reservation->status === 'Menunggu Pembayaran'
            && $reservation->payment_status === 'Menunggu'
            && $reservation->paymentDeadlineAt()?->lte($currentTime)
        ) {
            $updates = [
                'status' => 'Dibatalkan',
                'payment_status' => 'Kedaluwarsa',
                'note' => 'Pembayaran tidak diselesaikan dalam 10 menit sehingga draft reservasi dibatalkan otomatis.',
            ];
        }

        if (
            $reservation->payment_status === 'Lunas'
            && $reservation->status !== 'Selesai'
            && $reservation->ends_at !== null
            && $reservation->ends_at->lte($currentTime)
        ) {
            $updates = [
                'status' => 'Selesai',
                'note' => 'Jadwal layanan sudah lewat dan reservasi selesai otomatis.',
            ];
        }

        if ($updates !== []) {
            $reservation->forceFill($updates)->saveQuietly();
            $reservation->refresh();
        }

        return $reservation;
    }

    /**
     * @param  iterable<Reservation>  $reservations
     * @return Collection<int, Reservation>
     */
    public function syncMany(iterable $reservations, ?Carbon $currentTime = null): Collection
    {
        $currentTime ??= Carbon::now(config('app.timezone'));

        return collect($reservations)->map(function (Reservation $reservation) use ($currentTime): Reservation {
            return $this->sync($reservation, $currentTime);
        });
    }
}
