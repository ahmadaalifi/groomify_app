<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\DuitkuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DuitkuController extends Controller
{
    public function webhook(Request $request, DuitkuService $duitku): Response
    {
        $payload = $request->all();

        if (! $duitku->verifyCallback($payload)) {
            return response('Invalid signature', 400);
        }

        $reservation = Reservation::query()
            ->where('merchant_order_id', $payload['merchantOrderId'] ?? '')
            ->first();

        if (! $reservation) {
            return response('Reservation not found', 404);
        }

        $resultCode = (string) ($payload['resultCode'] ?? '');
        $isPaid = $resultCode === '00';

        $reservation->update([
            'status' => $isPaid ? 'Terkonfirmasi' : 'Menunggu Pembayaran',
            'payment_status' => $isPaid ? 'Lunas' : 'Menunggu',
            'payment_reference' => $payload['reference'] ?? $reservation->payment_reference,
            'paid_at' => $isPaid ? now() : null,
            'gateway_payload' => $payload,
            'note' => $isPaid
                ? 'Pembayaran QRIS berhasil dikonfirmasi oleh Duitku.'
                : 'Menunggu konfirmasi pembayaran QRIS dari Duitku.',
        ]);

        return response('OK');
    }

    public function return(Request $request): RedirectResponse
    {
        return redirect()
            ->route('reservations.current')
            ->with('status', 'Kamu sudah kembali dari halaman pembayaran. Status pembayaran akan otomatis diperbarui saat callback masuk.');
    }
}
