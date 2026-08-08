<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\XenditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class XenditController extends Controller
{
    public function webhook(Request $request, XenditService $xendit): Response
    {
        if (! $xendit->isValidCallback($request->header('x-callback-token'))) {
            return response('Invalid callback token', 400);
        }

        $payload = $request->all();
        $referenceId = (string) (
            $payload['reference_id']
            ?? $payload['external_id']
            ?? data_get($payload, 'data.reference_id')
            ?? ''
        );
        $paymentRequestId = (string) (
            $payload['payment_request_id']
            ?? data_get($payload, 'data.payment_request_id')
            ?? $payload['id']
            ?? ''
        );

        $reservation = Reservation::query()
            ->where(function ($query) use ($referenceId, $paymentRequestId) {
                if ($referenceId !== '') {
                    $query->orWhere('merchant_order_id', $referenceId);
                }

                if ($paymentRequestId !== '') {
                    $query->orWhere('payment_reference', $paymentRequestId);
                }
            })
            ->first();

        if (! $reservation) {
            return response('Reservation not found', 404);
        }

        $xendit->applyStatusPayload($reservation, $payload);

        return response('OK');
    }

    public function return(Request $request): RedirectResponse
    {
        $reservationId = $request->session()->get('reservation.current_id');

        if ($reservationId) {
            $reservation = Reservation::query()->find($reservationId);
            $xendit = app(XenditService::class);

            if ($reservation && $reservation->payment_status !== 'Lunas' && $xendit->shouldTreatReturnAsPaid()) {
                $xendit->markAsPaid($reservation, 'Pembayaran simulasi berhasil dikonfirmasi saat kembali dari halaman pembayaran.');
            }
        }

        return redirect()
            ->route('reservations.current')
            ->with('status', 'Reservasi Anda sudah aktif. Silakan cek detail jadwal dan capster Anda di halaman ini.')
            ->with('payment_popup', true);
    }
}
