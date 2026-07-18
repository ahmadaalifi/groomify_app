<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DuitkuService
{
    public function createTransaction(Reservation $reservation, string $callbackUrl, string $returnUrl): array
    {
        $merchantCode = (string) config('duitku.merchant_code');
        $apiKey = (string) config('duitku.api_key');

        if ($merchantCode === '' || $apiKey === '') {
            throw new RuntimeException('Konfigurasi Duitku belum lengkap. Isi merchant code dan API key dulu.');
        }

        $merchantOrderId = $reservation->merchant_order_id ?: sprintf('GRM-%d-%s', $reservation->id, now()->format('YmdHis'));
        $amount = (int) $reservation->total;
        $signature = md5($merchantCode.$merchantOrderId.$amount.$apiKey);
        $basePayload = [
            'merchantCode' => $merchantCode,
            'paymentAmount' => $amount,
            'merchantOrderId' => $merchantOrderId,
            'productDetails' => 'Reservasi '.$reservation->service->name.' - '.$reservation->barber->name,
            'customerVaName' => $reservation->user->name,
            'email' => $reservation->user->email,
            'phoneNumber' => $reservation->user->phone,
            'itemDetails' => [
                [
                    'name' => $reservation->service->name,
                    'price' => (int) $reservation->subtotal,
                    'quantity' => 1,
                ],
                [
                    'name' => 'Biaya layanan',
                    'price' => (int) $reservation->fee,
                    'quantity' => 1,
                ],
            ],
            'customerDetail' => [
                'firstName' => $reservation->user->name,
                'email' => $reservation->user->email,
                'phoneNumber' => $reservation->user->phone,
            ],
            'callbackUrl' => $callbackUrl,
            'returnUrl' => $returnUrl,
            'signature' => $signature,
            'expiryPeriod' => (int) config('duitku.expiry_minutes', 30),
        ];

        $attemptErrors = [];

        foreach ($this->resolvePaymentMethods($amount) as $paymentMethod) {
            $payload = [...$basePayload, 'paymentMethod' => $paymentMethod];
            $response = Http::asJson()
                ->acceptJson()
                ->timeout(30)
                ->post(rtrim((string) config('duitku.base_url'), '/').'/merchant/v2/inquiry', $payload);

            if ($response->failed()) {
                $responseBody = trim($response->body());
                $attemptErrors[] = $paymentMethod;

                if ($response->status() === 404 && str_contains(strtolower($responseBody), 'payment channel not available')) {
                    continue;
                }

                throw new RuntimeException(
                    'Gagal menghubungi Duitku. HTTP '.$response->status().($responseBody !== '' ? ' · '.$responseBody : '.')
                );
            }

            $data = $response->json();

            if (($data['statusCode'] ?? null) !== '00') {
                throw new RuntimeException($data['statusMessage'] ?? 'Transaksi Duitku ditolak.');
            }

            if (empty($data['paymentUrl'])) {
                throw new RuntimeException('Duitku tidak mengembalikan payment URL.');
            }

            return [
                'merchant_order_id' => $merchantOrderId,
                'payment_reference' => $data['reference'] ?? null,
                'payment_url' => $data['paymentUrl'],
                'payment_channel_code' => $paymentMethod,
                'gateway_payload' => $data,
            ];
        }

        throw new RuntimeException(
            'Semua channel QRIS yang dicoba tidak aktif di Duitku: '.implode(', ', $attemptErrors).'. Aktifkan salah satu channel QRIS di project Duitku atau ganti urutan channel.'
        );
    }

    public function verifyCallback(array $payload): bool
    {
        $merchantCode = (string) ($payload['merchantCode'] ?? '');
        $amount = (string) ($payload['amount'] ?? '');
        $merchantOrderId = (string) ($payload['merchantOrderId'] ?? '');
        $signature = (string) ($payload['signature'] ?? '');
        $apiKey = (string) config('duitku.api_key');

        if ($merchantCode === '' || $amount === '' || $merchantOrderId === '' || $signature === '' || $apiKey === '') {
            return false;
        }

        $expectedSignature = md5($merchantCode.$amount.$merchantOrderId.$apiKey);

        return hash_equals($expectedSignature, $signature);
    }

    private function resolvePaymentMethods(int $amount): array
    {
        $configuredMethods = collect(explode(',', (string) config('duitku.payment_method', '')))
            ->map(fn (string $method) => strtoupper(trim($method)))
            ->filter()
            ->values()
            ->all();

        if ($configuredMethods !== []) {
            return $configuredMethods;
        }

        $methods = $this->fetchPaymentMethods($amount);
        $qrisMethod = collect($methods)->first(function (array $method): bool {
            $name = strtoupper((string) ($method['paymentName'] ?? $method['name'] ?? ''));
            $code = strtoupper((string) ($method['paymentMethod'] ?? $method['code'] ?? ''));
            $keywords = ['QRIS', 'GV', 'LINKAJA', 'NOBU', 'SHOPEEPAY'];

            foreach ($keywords as $keyword) {
                if (str_contains($name, $keyword) || str_contains($code, $keyword)) {
                    return true;
                }
            }

            return false;
        });

        if (! $qrisMethod) {
            $availableMethods = collect($methods)
                ->map(fn (array $method) => trim(((string) ($method['paymentName'] ?? $method['name'] ?? 'Unknown')).' ['.((string) ($method['paymentMethod'] ?? $method['code'] ?? '-')).']'))
                ->implode(', ');

            throw new RuntimeException('Metode QRIS tidak ditemukan di akun Duitku ini.'.($availableMethods !== '' ? ' Metode tersedia: '.$availableMethods : ''));
        }

        return [(string) ($qrisMethod['paymentMethod'] ?? $qrisMethod['code'])];
    }

    private function fetchPaymentMethods(int $amount): array
    {
        $merchantCode = (string) config('duitku.merchant_code');
        $apiKey = (string) config('duitku.api_key');
        $datetime = now()->format('Y-m-d H:i:s');
        $signature = hash('sha256', $merchantCode.$amount.$datetime.$apiKey);

        $payload = [
            'merchantCode' => $merchantCode,
            'amount' => $amount,
            'datetime' => $datetime,
            'signature' => $signature,
        ];

        $response = Http::asJson()
            ->acceptJson()
            ->timeout(30)
            ->post(rtrim((string) config('duitku.base_url'), '/').'/merchant/paymentmethod/getpaymentmethod', $payload);

        if ($response->failed()) {
            $responseBody = trim($response->body());

            throw new RuntimeException(
                'Gagal mengambil daftar metode pembayaran Duitku. HTTP '.$response->status().($responseBody !== '' ? ' · '.$responseBody : '.')
            );
        }

        $data = $response->json();

        if (is_array($data) && array_is_list($data)) {
            return array_values(array_filter($data, 'is_array'));
        }

        foreach (['paymentFee', 'paymentMethod', 'data', 'result'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return array_values(array_filter($data[$key], 'is_array'));
            }
        }

        return [];
    }
}
