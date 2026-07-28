<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_services_but_schedule_requires_login(): void
    {
        $this->seed();

        $this->get(route('booking.services'))->assertOk();
        $this->get(route('booking.schedule'))->assertRedirect(route('login'));
    }

    public function test_selecting_service_as_guest_stores_booking_and_redirects_to_login(): void
    {
        $this->seed();

        $service = Service::query()->firstOrFail();

        $this->post(route('booking.services.select', $service))
            ->assertRedirect(route('login'));

        $this->assertSame($service->id, session('booking.service_id'));
    }

    public function test_authenticated_user_can_complete_booking_flow(): void
    {
        $this->seed();
        config()->set('xendit.secret_key', 'xnd_development_test');

        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response([
                'id' => 'inv-test-123',
                'external_id' => 'GRM-1-20260718010101',
                'status' => 'PENDING',
                'invoice_url' => 'https://checkout.xendit.co/web/mock-123',
            ], 200),
        ]);

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($user)->post(route('booking.services.select', $service));

        $this->actingAs($user)->post(route('booking.capsters.select', $barber));

        $response = $this->actingAs($user)->post(route('booking.schedule.store'), [
            'date' => '2026-10-06',
            'time' => '11:00 AM',
        ]);

        $reservation = Reservation::query()->orderByDesc('id')->firstOrFail();

        $response->assertRedirect(route('booking.payment.show', $reservation));

        $this->actingAs($user)
            ->get(route('booking.payment.show', $reservation))
            ->assertOk()
            ->assertSee('Pembayaran QRIS');

        $this->actingAs($user)
            ->post(route('booking.payment.confirm', $reservation))
            ->assertRedirect('https://checkout.xendit.co/web/mock-123');

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'payment_reference' => 'inv-test-123',
            'payment_status' => 'Menunggu',
        ]);
    }

    public function test_customer_can_cancel_payment_draft(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        $this->actingAs($user)
            ->post(route('booking.payment.cancel', $reservation))
            ->assertRedirect(route('history.index'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Menunggu Pembayaran',
            'payment_status' => 'Menunggu',
        ]);
    }

    public function test_xendit_webhook_marks_reservation_as_paid(): void
    {
        $this->seed();
        config()->set('xendit.webhook_token', 'xendit-webhook-test');

        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'merchant_order_id' => 'GRM-TEST-001',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        $this->postJson(route('xendit.webhook'), [
            'id' => 'inv-test-001',
            'external_id' => 'GRM-TEST-001',
            'status' => 'PAID',
            'payment_channel' => 'QRIS',
            'paid_at' => now()->toIso8601String(),
        ], [
            'x-callback-token' => 'xendit-webhook-test',
        ])->assertOk();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Terkonfirmasi',
            'payment_status' => 'Lunas',
            'payment_reference' => 'inv-test-001',
            'payment_channel_code' => 'QRIS',
        ]);
    }

    public function test_xendit_return_marks_simulation_payment_as_paid_in_local(): void
    {
        $this->seed();
        config()->set('xendit.secret_key', 'xnd_development_test');

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'merchant_order_id' => 'GRM-TEST-RETURN',
            'payment_reference' => 'inv-sim-001',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        $this->actingAs($user)
            ->withSession(['reservation.current_id' => $reservation->id])
            ->get(route('xendit.return'))
            ->assertRedirect(route('reservations.current'));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Terkonfirmasi',
            'payment_status' => 'Lunas',
        ]);
    }

    public function test_schedule_page_uses_selected_booking_date_in_hidden_field(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($user)
            ->withSession([
                'booking.service_id' => $service->id,
                'booking.barber_id' => $barber->id,
                'booking.date' => '2026-10-08',
                'booking.time' => '02:00 PM',
            ])
            ->get(route('booking.services'))
            ->assertOk()
            ->assertSee('data-selected-date="2026-10-08"', false)
            ->assertSee('name="date" value="2026-10-08"', false)
            ->assertSee('name="time" value="02:00 PM"', false);
    }
}
