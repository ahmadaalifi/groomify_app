<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class XenditService
{
    public function markAsPaid(Reservation $reservation, string $note = 'Pembayaran QRIS berhasil dikonfirmasi.'): Reservation
    {
        $isPastReservation = $reservation->reserved_at->isPast();

        $reservation->update([
            'status' => $isPastReservation ? 'Selesai' : 'Terkonfirmasi',
            'payment_status' => 'Lunas',
            'payment_channel_code' => $reservation->payment_channel_code ?: 'QRIS',
            'paid_at' => $reservation->paid_at ?: now(),
            'note' => $isPastReservation
                ? 'Pembayaran berhasil dan reservasi sudah selesai.'
                : $note,
        ]);

        return $reservation->fresh();
    }

    public function shouldTreatReturnAsPaid(): bool
    {
        $secretKey = (string) config('xendit.secret_key');

        return app()->environment('local')
            || str_starts_with($secretKey, 'xnd_development_');
    }

    public function createInvoice(Reservation $reservation, string $successUrl, string $failureUrl): array
    {
        $secretKey = (string) config('xendit.secret_key');

        if ($secretKey === '') {
            throw new RuntimeException('Konfigurasi Xendit belum lengkap. Isi secret key dulu.');
        }

        $merchantOrderId = filled($reservation->merchant_order_id)
            ? (string) $reservation->merchant_order_id
            : 'GRM-'.str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT);
        $externalId = $merchantOrderId.'-PAY-'.now(config('app.timezone'))->format('YmdHisv');
        $platformFee = (int) ceil(((int) $reservation->subtotal) * 0.11);
        $serviceFee = 2000;

        $payload = [
            'external_id' => $externalId,
            'amount' => (int) $reservation->total,
            'description' => 'Reservasi '.$reservation->service->name.' - '.$reservation->barber->name,
            'invoice_duration' => (int) config('xendit.invoice_duration', 1800),
            'currency' => 'IDR',
            'success_redirect_url' => $successUrl,
            'failure_redirect_url' => $failureUrl,
            'customer' => [
                'given_names' => $reservation->user->name,
                'email' => $reservation->user->email,
                'mobile_number' => $this->normalizePhoneNumber($reservation->user->phone),
            ],
            'available_qr_codes' => ['QRIS'],
            'items' => [
                [
                    'name' => $reservation->service->name,
                    'currency' => 'IDR',
                    'price' => (int) $reservation->subtotal,
                    'quantity' => 1,
                    'category' => 'Service',
                ],
                [
                    'name' => 'Service Fee',
                    'currency' => 'IDR',
                    'price' => $serviceFee,
                    'quantity' => 1,
                    'category' => 'Fee',
                ],
                [
                    'name' => 'Platform Fee 11%',
                    'currency' => 'IDR',
                    'price' => $platformFee,
                    'quantity' => 1,
                    'category' => 'Fee',
                ],
            ],
            'metadata' => [
                'reservation_id' => $reservation->id,
                'barber' => $reservation->barber->name,
                'service' => $reservation->service->name,
            ],
        ];

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->post(rtrim((string) config('xendit.base_url'), '/').'/v2/invoices', $payload);

        if ($response->failed()) {
            $responseBody = trim($response->body());

            throw new RuntimeException(
                'Gagal menghubungi Xendit. HTTP '.$response->status().($responseBody !== '' ? ' · '.$responseBody : '.')
            );
        }

        $data = $response->json();

        if (empty($data['invoice_url']) || empty($data['id'])) {
            throw new RuntimeException('Xendit tidak mengembalikan invoice URL yang valid.');
        }

        return [
            'merchant_order_id' => $merchantOrderId,
            'payment_reference' => $data['id'],
            'payment_url' => $data['invoice_url'],
            'payment_channel_code' => 'QRIS',
            'gateway_payload' => $data,
        ];
    }

    public function isValidCallback(?string $callbackToken): bool
    {
        $configuredToken = (string) config('xendit.webhook_token');

        return $configuredToken !== ''
            && $callbackToken !== null
            && hash_equals($configuredToken, $callbackToken);
    }

    public function applyStatusPayload(Reservation $reservation, array $payload): Reservation
    {
        $status = strtoupper((string) ($payload['status'] ?? data_get($payload, 'data.status') ?? ''));

        if ($status === '' && is_string($payload['event'] ?? null)) {
            $event = strtolower((string) $payload['event']);
            $status = str_contains($event, 'succeed') || str_contains($event, 'complete') ? 'SUCCEEDED' : $status;
        }

        $isPaid = in_array($status, ['PAID', 'SUCCEEDED', 'COMPLETED'], true);
        $isExpired = $status === 'EXPIRED';
        $isRetryableFailure = in_array($status, ['CANCELED', 'FAILED'], true);
        $paidAt = $payload['paid_at']
            ?? data_get($payload, 'data.paid_at')
            ?? data_get($payload, 'updated')
            ?? data_get($payload, 'data.updated');

        if ($isPaid) {
            $reservation->update([
                'payment_reference' => $payload['id']
                    ?? $payload['payment_request_id']
                    ?? data_get($payload, 'data.payment_request_id')
                    ?? $reservation->payment_reference,
                'payment_channel_code' => (string) ($payload['channel_code']
                    ?? data_get($payload, 'data.channel_code')
                    ?? $payload['payment_channel']
                    ?? $payload['payment_method']
                    ?? $reservation->payment_channel_code
                    ?? 'QRIS'),
                'paid_at' => $paidAt ? Carbon::parse((string) $paidAt) : now(),
                'gateway_payload' => $payload,
            ]);

            return $this->markAsPaid($reservation->fresh(), 'Pembayaran QRIS berhasil dikonfirmasi oleh Xendit.');
        }

        $reservation->update([
            'status' => $isExpired ? 'Dibatalkan' : 'Menunggu Pembayaran',
            'payment_status' => $isExpired ? 'Kedaluwarsa' : 'Menunggu',
            'payment_reference' => $payload['id']
                ?? $payload['payment_request_id']
                ?? data_get($payload, 'data.payment_request_id')
                ?? $reservation->payment_reference,
            'payment_channel_code' => (string) ($payload['channel_code']
                ?? data_get($payload, 'data.channel_code')
                ?? $payload['payment_channel']
                ?? $payload['payment_method']
                ?? $reservation->payment_channel_code
                ?? 'QRIS'),
            'paid_at' => null,
            'gateway_payload' => $payload,
            'note' => $isExpired
                ? 'Pembayaran Xendit kedaluwarsa sebelum diselesaikan.'
                : ($isRetryableFailure
                    ? 'Pembayaran dibatalkan di gateway. Anda masih bisa melanjutkan selama batas waktu belum habis.'
                    : 'Menunggu konfirmasi pembayaran QRIS dari Xendit.'),
        ]);

        return $reservation->fresh();
    }

    private function normalizePhoneNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '+620000000000';
        }

        if (str_starts_with($digits, '62')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+62'.substr($digits, 1);
        }

        return '+'.$digits;
    }
}
