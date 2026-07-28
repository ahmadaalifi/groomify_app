<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $services = collect([
            [
                'slug' => 'regular-service',
                'name' => 'Regular Service',
                'description' => "Groomy's Cut / Skin Fade / Long Trim",
                'duration_minutes' => 45,
                'price' => 50000,
                'badge' => 'Essential',
            ],
            [
                'slug' => 'fresh',
                'name' => 'Fresh',
                'description' => 'Haircut + Face Mask',
                'duration_minutes' => 60,
                'price' => 110000,
                'badge' => 'Fresh Look',
            ],
            [
                'slug' => 'relax',
                'name' => 'Relax',
                'description' => 'Haircut + Face Mask + Head Massage',
                'duration_minutes' => 75,
                'price' => 135000,
                'badge' => 'Best Choice',
            ],
            [
                'slug' => 'complete-grooming',
                'name' => 'Complete Grooming',
                'description' => 'Haircut + Face Mask + Head Massage + Australian Shaving',
                'duration_minutes' => 90,
                'price' => 170000,
                'badge' => 'Executive',
            ],
        ]);

        $barbers = collect([
            ['slug' => 'oji', 'name' => 'OJI', 'role' => 'Master of Classic Fade', 'experience_years' => 8, 'rating' => 4.9, 'specialty' => 'Fade, Pompadour, Beard Sculpting', 'availability_note' => 'Tersedia hari ini · 11:00 WIB', 'sort_order' => 1],
            ['slug' => 'kiki', 'name' => 'KIKI', 'role' => 'Pompadour Specialist', 'experience_years' => 5, 'rating' => 4.8, 'specialty' => 'Taper, Scissor Cut, Hair Tattoo', 'availability_note' => 'Tersedia hari ini · 13:00 WIB', 'sort_order' => 2],
            ['slug' => 'agung', 'name' => 'AGUNG', 'role' => 'Beard Styling Expert', 'experience_years' => 12, 'rating' => 5.0, 'specialty' => 'Classic Cut, Hot Towel Shave', 'availability_note' => 'Tersedia besok · 10:00 WIB', 'sort_order' => 3],
            ['slug' => 'herdi', 'name' => 'HERDI', 'role' => 'Hair Spa & Treatment', 'experience_years' => 4, 'rating' => 4.7, 'specialty' => 'Buzz Cut, Hair Styling, Color', 'availability_note' => 'Tersedia besok · 09:30 WIB', 'sort_order' => 4],
        ]);

        Service::query()->upsert($services->all(), ['slug'], ['name', 'description', 'duration_minutes', 'price', 'badge']);
        Barber::query()->upsert($barbers->all(), ['slug'], ['name', 'role', 'experience_years', 'rating', 'specialty', 'availability_note', 'sort_order']);

        $user = User::query()->updateOrCreate(
            ['email' => 'john@groomify.test'],
            [
                'name' => 'John',
                'username' => 'john',
                'phone' => '+62 822 9922 5991',
                'role' => 'customer',
                'password' => Hash::make('password123'),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@groomify.test'],
            [
                'name' => 'Admin Groomify',
                'username' => 'admin',
                'phone' => '+62 818 0397 4879',
                'role' => 'admin',
                'password' => Hash::make('password123'),
            ],
        );

        $serviceMap = Service::query()->pluck('id', 'slug');
        $barberMap = Barber::query()->pluck('id', 'slug');

        $reservations = [
            [
                'user_id' => $user->id,
                'service_id' => $serviceMap['regular-service'],
                'barber_id' => $barberMap['oji'],
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 50000,
                'fee' => 2000,
                'total' => 52000,
                'reserved_at' => Carbon::parse('2026-06-24 14:30:00'),
                'ends_at' => Carbon::parse('2026-06-24 15:15:00'),
                'note' => 'Rapikan samping dan belakang.',
            ],
            [
                'user_id' => $user->id,
                'service_id' => $serviceMap['fresh'],
                'barber_id' => $barberMap['kiki'],
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 110000,
                'fee' => 2000,
                'total' => 112000,
                'reserved_at' => Carbon::parse('2026-07-05 10:00:00'),
                'ends_at' => Carbon::parse('2026-07-05 11:00:00'),
                'note' => 'Tambahkan face mask setelah haircut.',
            ],
            [
                'user_id' => $user->id,
                'service_id' => $serviceMap['relax'],
                'barber_id' => $barberMap['agung'],
                'status' => 'Terkonfirmasi',
                'payment_method' => 'QRIS',
                'payment_status' => 'Menunggu',
                'subtotal' => 135000,
                'fee' => 2000,
                'total' => 137000,
                'reserved_at' => Carbon::parse('2026-08-12 10:30:00'),
                'ends_at' => Carbon::parse('2026-08-12 11:45:00'),
                'note' => 'Pakai cooling shampoo.',
            ],
        ];

        foreach ($reservations as $reservation) {
            Reservation::query()->updateOrCreate(
                [
                    'user_id' => $reservation['user_id'],
                    'service_id' => $reservation['service_id'],
                    'barber_id' => $reservation['barber_id'],
                    'reserved_at' => $reservation['reserved_at'],
                ],
                $reservation,
            );
        }

        $testUser = User::query()->updateOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'username' => 'testuser',
            'phone' => '+62 811 0000 0000',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $guestReviewer = User::query()->updateOrCreate([
            'email' => 'fajar@groomify.test',
        ], [
            'name' => 'Fajar',
            'username' => 'fajar',
            'phone' => '+62 812 1000 2200',
            'role' => 'customer',
            'password' => Hash::make('password123'),
        ]);

        $completedReservation = Reservation::query()
            ->where('user_id', $user->id)
            ->where('status', 'Selesai')
            ->first();

        if ($completedReservation) {
            Review::query()->updateOrCreate(
                ['reservation_id' => $completedReservation->id],
                [
                    'user_id' => $user->id,
                'service_id' => $completedReservation->service_id,
                'barber_id' => $completedReservation->barber_id,
                'rating' => 5,
                'title' => 'Hasilnya rapih',
                'comment' => 'Potongannya rapih, barbernya enak diajak diskusi, dan hasil akhirnya sesuai yang diminta.',
                ],
            );
        }

        $fajarReservation = Reservation::query()->updateOrCreate(
            [
                'user_id' => $guestReviewer->id,
                'service_id' => $serviceMap['complete-grooming'],
                'barber_id' => $barberMap['herdi'],
                'reserved_at' => Carbon::parse('2026-05-09 16:00:00'),
            ],
            [
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 170000,
                'fee' => 2000,
                'total' => 172000,
                'ends_at' => Carbon::parse('2026-05-09 17:30:00'),
                'note' => 'Perawatan lengkap dengan shaving.',
            ],
        );

        Review::query()->updateOrCreate(
            ['reservation_id' => $fajarReservation->id],
            [
                'user_id' => $guestReviewer->id,
                'service_id' => $fajarReservation->service_id,
                'barber_id' => $fajarReservation->barber_id,
                'rating' => 5,
                'title' => 'Nyaman dan presisi',
                'comment' => 'Pelayanannya tenang, hasil cukurnya bersih, dan finishing-nya terasa premium.',
            ],
        );

        $testReservation = Reservation::query()->updateOrCreate(
            [
                'user_id' => $testUser->id,
                'service_id' => $serviceMap['relax'],
                'barber_id' => $barberMap['kiki'],
                'reserved_at' => Carbon::parse('2026-04-18 11:00:00'),
            ],
            [
                'status' => 'Selesai',
                'payment_method' => 'QRIS',
                'payment_status' => 'Lunas',
                'subtotal' => 135000,
                'fee' => 2000,
                'total' => 137000,
                'ends_at' => Carbon::parse('2026-04-18 12:15:00'),
                'note' => 'Minta sesi relaks dan pijat kepala.',
            ],
        );

        Review::query()->updateOrCreate(
            ['reservation_id' => $testReservation->id],
            [
                'user_id' => $testUser->id,
                'service_id' => $testReservation->service_id,
                'barber_id' => $testReservation->barber_id,
                'rating' => 4,
                'title' => 'Cepat dan tetap rapih',
                'comment' => 'Booking dari HP enak, datang tinggal duduk, dan prosesnya cepat tanpa terasa buru-buru.',
            ],
        );
    }
}
