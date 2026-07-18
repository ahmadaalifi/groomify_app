<?php

namespace Tests\Feature;

use App\Models\Barber;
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
        config()->set('duitku.merchant_code', 'D1234');
        config()->set('duitku.api_key', 'test-key');
        config()->set('duitku.payment_method', 'QRISMOCK');

        Http::fake([
            'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry' => Http::response([
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
                'reference' => 'REF-123',
                'paymentUrl' => 'https://sandbox.duitku.com/pay/mock-123',
            ], 200),
        ]);

        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($user)
            ->post(route('booking.services.select', $service))
            ->assertRedirect(route('booking.capsters'));

        $this->actingAs($user)
            ->post(route('booking.capsters.select', $barber))
            ->assertRedirect(route('booking.schedule'));

        $this->actingAs($user)
            ->post(route('booking.schedule.store'), [
                'date' => '2026-10-06',
                'time' => '11:00 AM',
            ])
            ->assertRedirect(route('booking.payment'));

        $this->actingAs($user)
            ->post(route('booking.payment.confirm'))
            ->assertRedirect('https://sandbox.duitku.com/pay/mock-123');

        $this->assertDatabaseHas('reservations', [
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'payment_method' => 'QRIS',
            'payment_reference' => 'REF-123',
            'payment_status' => 'Menunggu',
        ]);
    }
}
