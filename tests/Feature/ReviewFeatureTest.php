<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReviewFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_review_for_completed_reservation(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Selesai',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 100000,
            'fee' => 2000,
            'total' => 102000,
            'reserved_at' => Carbon::parse('2026-07-10 10:00:00'),
            'ends_at' => Carbon::parse('2026-07-10 10:45:00'),
            'note' => 'Reservasi test review.',
        ]);

        $this->actingAs($user)
            ->post(route('reservations.review.store', $reservation), [
                'rating' => 5,
                'comment' => 'Booking cepat, barber ramah, dan hasil potongannya bersih.',
            ])
            ->assertRedirect(route('reservations.review.create', $reservation));

        $this->assertDatabaseHas('reviews', [
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'rating' => 5,
            'title' => null,
        ]);
    }

    public function test_user_can_submit_review_when_admin_marks_future_reservation_as_completed(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Selesai',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 100000,
            'fee' => 2000,
            'total' => 102000,
            'reserved_at' => Carbon::parse('2026-07-25 10:00:00'),
            'ends_at' => Carbon::parse('2026-07-25 10:45:00'),
            'note' => 'Reservasi future tapi sudah ditandai selesai oleh admin.',
        ]);

        $this->actingAs($user)
            ->get(route('reservations.review.create', $reservation))
            ->assertOk()
            ->assertSee('Bagaimana pengalaman Anda hari ini?');
    }

    public function test_review_success_page_can_be_seen_once_after_submit(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Selesai',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 100000,
            'fee' => 2000,
            'total' => 102000,
            'reserved_at' => Carbon::parse('2026-07-10 10:00:00'),
            'ends_at' => Carbon::parse('2026-07-10 10:45:00'),
            'note' => 'Reservasi test review sukses.',
        ]);

        $this->actingAs($user)
            ->withSession(['review_submitted_reservation_id' => $reservation->id]);

        $reservation->review()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'rating' => 5,
            'title' => 'Mantap',
            'comment' => 'Pelayanan nyaman dan hasilnya bersih.',
        ]);

        $this->actingAs($user)
            ->withSession(['review_submitted_reservation_id' => $reservation->id])
            ->get(route('reservations.review.create', $reservation))
            ->assertOk()
            ->assertSee('Review Terkirim!');
    }

    public function test_user_cannot_submit_review_for_future_reservation(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservation = Reservation::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'Selesai')
            ->latest('reserved_at')
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('reservations.review.store', $reservation), [
                'rating' => 4,
                'comment' => 'Belum waktunya direview.',
            ])
            ->assertForbidden();
    }

    public function test_influence_review_submit_redirects_back_to_reservation_detail_and_updates_barber_rating(): void
    {
        $this->seed();

        $user = User::query()->where('email', 'test@example.com')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->create([
            'slug' => 'review-test-barber',
            'name' => 'Review Test Barber',
            'role' => 'Testing Barber',
            'experience_years' => 2,
            'rating' => 0,
            'specialty' => 'Testing',
            'availability_note' => 'Tersedia',
            'sort_order' => 99,
        ]);

        $reservation = Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Selesai',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 100000,
            'fee' => 2000,
            'total' => 102000,
            'reserved_at' => Carbon::parse('2026-07-28 10:00:00'),
            'ends_at' => Carbon::parse('2026-07-28 10:45:00'),
            'note' => 'Reservasi influence review.',
        ]);

        $this->actingAs($user)
            ->withSession(['disc_theme' => 'influence'])
            ->post(route('reservations.review.store', $reservation), [
                'rating' => 4,
                'title' => 'Nyaman',
                'comment' => 'Pelayanannya nyaman dan hasilnya rapi sekali.',
            ])
            ->assertRedirect(route('reservations.show', $reservation).'#review-panel')
            ->assertSessionHas('status', 'Ulasan berhasil dikirim.');

        $this->assertDatabaseHas('reviews', [
            'reservation_id' => $reservation->id,
            'barber_id' => $barber->id,
            'rating' => 4,
            'title' => 'Nyaman',
        ]);

        $this->assertDatabaseHas('barbers', [
            'id' => $barber->id,
            'rating' => 4,
        ]);
    }
}
