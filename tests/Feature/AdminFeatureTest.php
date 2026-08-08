<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_dashboard_and_reservations_page(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Lihat App Customer')
            ->assertDontSee('Kelola Layanan')
            ->assertDontSee('Kelola Capster')
            ->assertDontSee('Kelola Reservasi');

        $this->actingAs($admin)
            ->get(route('admin.reservations.index'))
            ->assertOk()
            ->assertSee('Kelola Reservasi');

        $reservation = Reservation::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Detail Reservasi');
    }

    public function test_admin_can_read_customer_review_on_reservation_detail(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->has('review')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Ulasan Customer')
            ->assertSee('Hasilnya rapih')
            ->assertSee('Diulas pada');
    }

    public function test_customer_cannot_access_admin_area(): void
    {
        $this->seed();

        $customer = User::query()->where('email', 'john@groomify.test')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Halaman ini hanya bisa diakses admin barbershop.');
    }

    public function test_non_admin_login_from_admin_intent_falls_back_to_home(): void
    {
        $this->seed();

        $customer = User::query()->where('email', 'john@groomify.test')->firstOrFail();

        $this->withSession([
            'url.intended' => route('admin.dashboard'),
        ])->post(route('login.store'), [
            'login' => 'john@groomify.test',
            'password' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_login_ignores_customer_intended_url_and_goes_to_admin_dashboard(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();

        $this->withSession([
            'url.intended' => route('booking.payment'),
        ])->post(route('login.store'), [
            'login' => 'admin@groomify.test',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_can_mark_paid_reservation_as_completed(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Terkonfirmasi',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addMinutes(45),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.status', $reservation), [
                'status' => 'Selesai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Selesai',
        ]);
    }

    public function test_admin_cannot_complete_unpaid_reservation(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Menunggu',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->subDay(),
            'ends_at' => now()->subDay()->addMinutes(45),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.status', $reservation), [
                'status' => 'Selesai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => 'Menunggu Pembayaran',
            'payment_status' => 'Menunggu',
        ]);
    }

    public function test_admin_can_create_service_and_barber(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'name' => 'Express Polish',
                'description' => 'Haircut cepat dengan styling ringan.',
                'duration_minutes' => 30,
                'price' => 65000,
                'badge' => 'Quick',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('services', [
            'name' => 'Express Polish',
            'price' => 65000,
            'duration_minutes' => 30,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.barbers.store'), [
                'name' => 'Raka',
                'role' => 'Senior Barber',
                'experience_years' => 6,
                'rating' => 4.9,
                'specialty' => 'Classic cut, fade',
                'availability_note' => 'Tersedia hari ini · 15:00 WIB',
                'sort_order' => 5,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('barbers', [
            'name' => 'Raka',
            'role' => 'Senior Barber',
            'sort_order' => 5,
        ]);
    }

    public function test_admin_can_view_service_and_barber_management_pages(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertSee('Daftar Layanan')
            ->assertSee('Tambah Layanan')
            ->assertSee('Hapus');

        $this->actingAs($admin)
            ->get(route('admin.services.create'))
            ->assertOk()
            ->assertSee('Tambah Layanan Baru')
            ->assertSee('Simpan Layanan');

        $this->actingAs($admin)
            ->get(route('admin.services.edit', $service))
            ->assertOk()
            ->assertSee('Edit Layanan')
            ->assertSee($service->name);

        $this->actingAs($admin)
            ->get(route('admin.barbers.index'))
            ->assertOk()
            ->assertSee('Daftar Capster')
            ->assertSee('Tambah Capster')
            ->assertSee('Hapus');

        $this->actingAs($admin)
            ->get(route('admin.barbers.create'))
            ->assertOk()
            ->assertSee('Tambah Capster Baru')
            ->assertSee('Simpan Capster');

        $this->actingAs($admin)
            ->get(route('admin.barbers.edit', $barber))
            ->assertOk()
            ->assertSee('Edit Capster')
            ->assertSee($barber->name);

        $customer = User::query()->where('role', 'customer')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Daftar Pelanggan')
            ->assertSee('Tambah Pelanggan')
            ->assertSee('Hapus');

        $this->actingAs($admin)
            ->get(route('admin.customers.create'))
            ->assertOk()
            ->assertSee('Tambah Pelanggan Baru')
            ->assertSee('Simpan Pelanggan');

        $this->actingAs($admin)
            ->get(route('admin.customers.edit', $customer))
            ->assertOk()
            ->assertSee('Edit Pelanggan')
            ->assertSee($customer->name);
    }

    public function test_admin_can_delete_unused_service_and_barber(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $service = Service::query()->create([
            'name' => 'Temporary Service',
            'slug' => 'temporary-service',
            'description' => 'Dipakai untuk pengujian.',
            'duration_minutes' => 30,
            'price' => 45000,
        ]);
        $barber = Barber::query()->create([
            'name' => 'TEMP',
            'slug' => 'temp',
            'role' => 'Junior Barber',
            'experience_years' => 1,
            'rating' => 4.2,
            'specialty' => 'Basic cut',
            'availability_note' => 'Standby',
            'sort_order' => 99,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.services.destroy', $service))
            ->assertRedirect();

        $this->actingAs($admin)
            ->delete(route('admin.barbers.destroy', $barber))
            ->assertRedirect();

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
        $this->assertDatabaseMissing('barbers', ['id' => $barber->id]);
    }

    public function test_admin_can_create_update_and_delete_unused_customer(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.customers.store'), [
                'name' => 'Rizky Customer',
                'username' => 'rizkycustomer',
                'phone' => '+62 813 1111 2222',
                'email' => 'rizky@groomify.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect();

        $customer = User::query()->where('email', 'rizky@groomify.test')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'role' => 'customer',
            'username' => 'rizkycustomer',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.customers.update', $customer), [
                'name' => 'Rizky Update',
                'username' => 'rizkyupdate',
                'phone' => '+62 813 9999 0000',
                'email' => 'rizky-update@groomify.test',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Rizky Update',
            'username' => 'rizkyupdate',
            'email' => 'rizky-update@groomify.test',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }

    public function test_admin_cannot_delete_service_or_barber_that_is_already_used(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.services.destroy', $service))
            ->assertRedirect();

        $this->actingAs($admin)
            ->delete(route('admin.barbers.destroy', $barber))
            ->assertRedirect();

        $this->assertDatabaseHas('services', ['id' => $service->id]);
        $this->assertDatabaseHas('barbers', ['id' => $barber->id]);
    }

    public function test_admin_can_delete_customer_that_already_has_activity(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $customer = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $reservationIds = Reservation::query()
            ->where('user_id', $customer->id)
            ->pluck('id');

        $this->actingAs($admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect()
            ->assertSessionHas('status', "Akun pelanggan {$customer->name} berhasil dihapus.");

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);

        foreach ($reservationIds as $reservationId) {
            $this->assertDatabaseMissing('reservations', ['id' => $reservationId]);
        }

        $this->assertDatabaseMissing('reviews', ['user_id' => $customer->id]);
    }

    public function test_dashboard_shows_quick_actions_for_paid_reservations(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $service = Service::query()->firstOrFail();
        $barber = Barber::query()->firstOrFail();

        Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->subHour(),
            'ends_at' => now()->addMinutes(45),
        ]);

        Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $service->id,
            'barber_id' => $barber->id,
            'status' => 'Terkonfirmasi',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->subMinutes(30),
            'ends_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Sudah Datang')
            ->assertSee('Tandai Selesai');
    }

    public function test_dashboard_normalizes_paid_status_for_confirmed_reservations(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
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

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['search' => $reservation->booking_code]))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee('Menunggu</td>', false);

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'payment_status' => 'Lunas',
        ]);
    }

    public function test_dashboard_prioritizes_recently_paid_reservations_and_supports_search(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $user = User::query()->where('email', 'john@groomify.test')->firstOrFail();
        $barber = Barber::query()->firstOrFail();
        $olderService = Service::query()->create([
            'name' => 'Legacy Cut',
            'slug' => 'legacy-cut',
            'description' => 'Layanan lama.',
            'duration_minutes' => 45,
            'price' => 50000,
        ]);
        $newerService = Service::query()->create([
            'name' => 'Priority Trim',
            'slug' => 'priority-trim',
            'description' => 'Layanan terbaru.',
            'duration_minutes' => 45,
            'price' => 60000,
        ]);

        Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $olderService->id,
            'barber_id' => $barber->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
            'paid_at' => now()->subMinutes(11),
        ]);

        Reservation::query()->create([
            'user_id' => $user->id,
            'service_id' => $newerService->id,
            'barber_id' => $barber->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 60000,
            'fee' => 2000,
            'total' => 62000,
            'reserved_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addMinutes(45),
            'paid_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Priority Trim', 'Legacy Cut'])
            ->assertSee('Baru Bayar');

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['search' => 'Priority Trim']))
            ->assertOk()
            ->assertSee('Priority Trim')
            ->assertDontSee('Legacy Cut');
    }

    public function test_reservation_detail_shows_quick_actions_for_paid_reservation(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->subHour(),
            'ends_at' => now()->addMinutes(45),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Aksi Cepat')
            ->assertSee('Sudah Datang')
            ->assertDontSee('Tandai Selesai');
    }

    public function test_reservations_index_highlights_fresh_reservation(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@groomify.test')->firstOrFail();
        $reservation = Reservation::query()->create([
            'user_id' => User::query()->where('email', 'john@groomify.test')->firstOrFail()->id,
            'service_id' => Service::query()->firstOrFail()->id,
            'barber_id' => Barber::query()->firstOrFail()->id,
            'status' => 'Menunggu Pembayaran',
            'payment_method' => 'QRIS',
            'payment_status' => 'Lunas',
            'subtotal' => 50000,
            'fee' => 2000,
            'total' => 52000,
            'reserved_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addMinutes(45),
            'paid_at' => now()->subMinutes(4),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reservations.index', ['search' => $reservation->booking_code]))
            ->assertOk()
            ->assertSee('Baru Bayar');
    }
}
