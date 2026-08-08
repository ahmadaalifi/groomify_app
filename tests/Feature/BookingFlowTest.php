<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_opening_booking_flow(): void
    {
        $this->seed();

        $this->get(route('booking.services'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Masuk dulu untuk lanjut booking.');

        $this->assertSame('/booking/services', session('url.intended'));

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
            'time' => '11:00',
        ]);

        $reservation = Reservation::query()->orderByDesc('id')->firstOrFail();

        $response->assertRedirect(route('booking.payment'));

        $this->actingAs($user)
            ->get(route('booking.payment.show', $reservation))
            ->assertOk()
            ->assertSee('Pembayaran QRIS');

        $this->actingAs($user)
            ->get(route('reservations.payment.confirm', $reservation))
            ->assertRedirect('https://checkout.xendit.co/web/mock-123');

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'payment_reference' => 'inv-test-123',
            'payment_status' => 'Menunggu',
            'fee' => 7500,
            'total' => 57500,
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
            ->post(route('reservations.cancel', $reservation))
            ->assertRedirect(route('history.index'))
            ->assertSessionHas('status', 'Reservasi berhasil dibatalkan.');

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Dibatalkan',
        ]);
    }

    public function test_customer_can_cancel_current_payment_even_when_requested_reservation_is_stale(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $otherCustomer = User::query()->create([
            'name' => 'Other Customer',
            'username' => 'othercustomer',
            'phone' => '+62 812 0000 0001',
            'role' => 'customer',
            'email' => 'other@groomify.test',
            'password' => 'password123',
        ]);

        $otherReservation = Reservation::query()->create([
            'user_id' => $otherCustomer->id,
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

        $ownReservation = Reservation::query()->create([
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
            ->post(route('booking.payment.cancel.current'), [
                'reservation' => $otherReservation->id,
            ])
            ->assertRedirect(route('history.index'))
            ->assertSessionHas('status', 'Reservasi berhasil dibatalkan.');

        $this->assertDatabaseHas('reservations', [
            'id' => $ownReservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Dibatalkan',
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $otherReservation->id,
            'status' => 'Menunggu Pembayaran',
            'payment_status' => 'Menunggu',
        ]);
    }

    public function test_customer_is_redirected_gracefully_when_canceling_other_users_reservation(): void
    {
        $this->seed();

        $customer = User::query()->create([
            'name' => 'No Draft Customer',
            'username' => 'nodraftcustomer',
            'phone' => '+62 812 0000 0004',
            'role' => 'customer',
            'email' => 'nodraft@groomify.test',
            'password' => 'password123',
        ]);
        $otherCustomer = User::query()->create([
            'name' => 'Other Customer',
            'username' => 'othercustomer',
            'phone' => '+62 812 0000 0001',
            'role' => 'customer',
            'email' => 'other@groomify.test',
            'password' => 'password123',
        ]);

        $reservation = Reservation::query()->create([
            'user_id' => $otherCustomer->id,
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

        $this->actingAs($customer)
            ->post(route('reservations.cancel', $reservation))
            ->assertRedirect(route('history.index'))
            ->assertSessionHas('status', 'Draft pembayaran yang dipilih sudah tidak tersedia.')
            ->assertSessionMissing('error');
    }

    public function test_customer_can_cancel_own_pending_reservation_even_when_old_route_posts_stale_foreign_id(): void
    {
        $this->seed();

        $customer = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $otherCustomer = User::query()->create([
            'name' => 'Other Customer',
            'username' => 'othercustomerstale',
            'phone' => '+62 812 0000 0002',
            'role' => 'customer',
            'email' => 'other-stale@groomify.test',
            'password' => 'password123',
        ]);

        $foreignReservation = Reservation::query()->create([
            'user_id' => $otherCustomer->id,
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

        $ownReservation = Reservation::query()->create([
            'user_id' => $customer->id,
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

        $this->actingAs($customer)
            ->post(route('reservations.cancel', $foreignReservation))
            ->assertRedirect(route('history.index'))
            ->assertSessionHas('status', 'Reservasi berhasil dibatalkan.');

        $this->assertDatabaseHas('reservations', [
            'id' => $ownReservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Dibatalkan',
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $foreignReservation->id,
            'status' => 'Menunggu Pembayaran',
            'payment_status' => 'Menunggu',
        ]);
    }

    public function test_customer_can_cancel_own_confirmed_unpaid_reservation_when_old_route_posts_stale_foreign_id(): void
    {
        $this->seed();

        $customer = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $otherCustomer = User::query()->create([
            'name' => 'Other Customer Confirmed',
            'username' => 'otherconfirmedstale',
            'phone' => '+62 812 0000 0003',
            'role' => 'customer',
            'email' => 'other-confirmed-stale@groomify.test',
            'password' => 'password123',
        ]);

        $foreignReservation = Reservation::query()->create([
            'user_id' => $otherCustomer->id,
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

        $ownReservation = Reservation::query()->create([
            'user_id' => $customer->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Terkonfirmasi',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
        ]);

        $this->actingAs($customer)
            ->post(route('reservations.cancel', $foreignReservation))
            ->assertRedirect(route('history.index'))
            ->assertSessionHas('status', 'Reservasi berhasil dibatalkan.');

        $this->assertDatabaseHas('reservations', [
            'id' => $ownReservation->id,
            'status' => 'Dibatalkan',
            'payment_status' => 'Dibatalkan',
        ]);
    }

    public function test_cancel_current_payment_without_active_draft_returns_to_history(): void
    {
        $this->seed();

        $user = User::query()->create([
            'name' => 'No Reservation User',
            'username' => 'noreservationuser',
            'phone' => '+62 812 0000 0999',
            'role' => 'customer',
            'email' => 'noreservation@groomify.test',
            'password' => 'password123',
        ]);

        $this->actingAs($user)
            ->post(route('booking.payment.cancel.current'), [
                'reservation' => 999999,
            ])
            ->assertRedirect(route('history.index'))
            ->assertSessionHas('status', 'Draft pembayaran yang dipilih sudah tidak tersedia.');
    }

    public function test_authenticated_pages_send_no_cache_headers(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('history.index'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=0, must-revalidate, no-cache, no-store, private')
            ->assertHeader('Pragma', 'no-cache');
    }

    public function test_influence_theme_uses_influence_payment_page(): void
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
            ->withSession(['disc_theme' => 'influence'])
            ->get(route('booking.payment', ['reservation' => $reservation->id]))
            ->assertOk()
            ->assertSee('#'.$reservation->booking_code)
            ->assertSee('Ringkasan')
            ->assertSee(route('booking.payment.cancel.current'), false)
            ->assertSee('Bayar Sekarang');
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

    public function test_xendit_canceled_status_keeps_draft_retryable_until_deadline(): void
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
            'merchant_order_id' => 'GRM-TEST-CANCEL',
            'payment_reference' => 'inv-cancel-001',
            'subtotal' => 50000,
            'fee' => 7500,
            'total' => 57500,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
            'created_at' => now()->subMinutes(2),
            'updated_at' => now()->subMinutes(2),
        ]);

        $this->postJson(route('xendit.webhook'), [
            'id' => 'inv-cancel-001',
            'external_id' => 'GRM-TEST-CANCEL',
            'status' => 'CANCELED',
            'payment_channel' => 'QRIS',
        ], [
            'x-callback-token' => 'xendit-webhook-test',
        ])->assertOk();

        $reservation->refresh();

        $this->assertSame('Menunggu Pembayaran', $reservation->status);
        $this->assertSame('Menunggu', $reservation->payment_status);
        $this->assertTrue($reservation->canContinuePayment());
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
                'booking.time' => '14:00',
            ])
            ->get(route('booking.services'))
            ->assertOk()
            ->assertSee('data-selected-date="2026-10-08"', false)
            ->assertSee('name="date" value="2026-10-08"', false)
            ->assertSee('name="time" value="14:00"', false);
    }

    public function test_steadiness_booking_page_disables_busy_slot_for_selected_capster(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-05 09:00:00', config('app.timezone')));

        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $otherUser = User::query()->create([
            'name' => 'Busy Slot Customer',
            'username' => 'busyslotcustomer',
            'phone' => '+62 812 0000 0101',
            'role' => 'customer',
            'email' => 'busy-slot@groomify.test',
            'password' => 'password123',
        ]);

        Reservation::query()->create([
            'user_id' => $otherUser->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Terkonfirmasi',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => '2026-08-07 11:00:00',
            'ends_at' => '2026-08-07 11:45:00',
        ]);

        $this->actingAs($user)
            ->withSession([
                'disc_theme' => 'steadiness',
                'booking.service_id' => $service->id,
                'booking.barber_id' => $barber->id,
                'booking.date' => '2026-08-07',
                'booking.time' => '11:00',
            ])
            ->get(route('booking.services'))
            ->assertOk()
            ->assertSee('data-selected-barber-id="'.$barber->id.'"', false)
            ->assertSee('data-slot="11:00"', false)
            ->assertSee('slot-pill is-disabled', false)
            ->assertDontSee('name="time" value="11:00"', false);

        Carbon::setTestNow();
    }

    public function test_schedule_store_rejects_booking_time_that_has_already_passed_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-03 15:30:00', config('app.timezone')));

        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($user)
            ->withSession([
                'booking.service_id' => $service->id,
                'booking.barber_id' => $barber->id,
            ])
            ->from(route('booking.services'))
            ->post(route('booking.schedule.store'), [
                'date' => '2026-08-03',
                'time' => '15:00',
            ])
            ->assertRedirect(route('booking.services'))
            ->assertSessionHas('error', 'Waktu reservasi yang dipilih telah lewat. Silakan pilih waktu lain.');

        $this->assertDatabaseMissing('reservations', [
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'reserved_at' => '2026-08-03 15:00:00',
        ]);

        Carbon::setTestNow();
    }

    public function test_booking_slots_follow_updated_weekday_operating_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-03 08:00:00', config('app.timezone')));

        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($user)
            ->withSession([
                'booking.service_id' => $service->id,
                'booking.barber_id' => $barber->id,
                'booking.date' => '2026-08-03',
            ])
            ->get(route('booking.services'))
            ->assertOk()
            ->assertSee('10:00')
            ->assertSee('20:00')
            ->assertDontSee('21:00');

        Carbon::setTestNow();
    }

    public function test_booking_slots_follow_updated_sunday_operating_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-09 08:00:00', config('app.timezone')));

        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($user)
            ->withSession([
                'booking.service_id' => $service->id,
                'booking.barber_id' => $barber->id,
                'booking.date' => '2026-08-09',
            ])
            ->get(route('booking.services'))
            ->assertOk()
            ->assertSee('09:00')
            ->assertSee('18:00')
            ->assertDontSee('19:00');

        Carbon::setTestNow();
    }
}
