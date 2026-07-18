<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Services\DuitkuService;
use App\Services\XenditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class GroomifyController extends Controller
{
    public function home(): View
    {
        $featuredReviews = Review::query()
            ->with(['user', 'barber', 'service'])
            ->latest()
            ->limit(3)
            ->get();

        return view('pages.home', [
            'services' => Service::query()->orderBy('id')->limit(4)->get()->map(fn (Service $service) => $this->decorateService($service)),
            'capsters' => Barber::query()->orderBy('sort_order')->limit(4)->get()->map(fn (Barber $barber) => $this->decorateBarber($barber)),
            'featuredReviews' => $featuredReviews,
            'reviewAverage' => number_format((float) Review::query()->avg('rating'), 1),
            'reviewCount' => Review::query()->count(),
            'footerTagline' => 'Penyedia layanan grooming pria terbaik yang mengedepankan presisi dan kenyamanan dalam setiap potongan.',
        ]);
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $upcomingReservation = $this->upcomingReservationFor($user->id);
        $recentReservations = $user->reservations()
            ->with(['service', 'barber'])
            ->latest('reserved_at')
            ->limit(2)
            ->get();

        return view('pages.dashboard', [
            'dashboard' => [
                'user' => $user->name,
                'recent_activity' => $recentReservations->map(fn (Reservation $reservation) => $this->decorateReservation($reservation)),
                'next_visit' => $upcomingReservation ? $this->decorateReservation($upcomingReservation) : null,
                'stats' => [
                    'total_visits' => $user->reservations()->count(),
                    'points' => $user->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                    'member_status' => $user->reservations()->count() >= 4 ? 'Platinum Executive' : 'Gold Member',
                ],
            ],
        ]);
    }

    public function services(): View
    {
        return view('pages.booking.services', [
            'services' => Service::query()->orderBy('id')->get()->map(fn (Service $service) => $this->decorateService($service)),
            'step' => 1,
            'stepRoutes' => $this->stepRoutes(),
        ]);
    }

    public function selectService(Request $request, Service $service): RedirectResponse
    {
        $request->session()->put('booking.service_id', $service->id);
        $request->session()->forget(['booking.barber_id', 'booking.date', 'booking.time']);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.capsters'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk lanjut booking.');
        }

        return redirect()->route('booking.capsters');
    }

    public function capsters(): View
    {
        return view('pages.booking.capsters', [
            'capsters' => Barber::query()->orderBy('sort_order')->get()->map(fn (Barber $barber) => $this->decorateBarber($barber)),
            'step' => 2,
            'stepRoutes' => $this->stepRoutes(),
        ]);
    }

    public function selectCapster(Request $request, Barber $barber): RedirectResponse
    {
        if (! $request->session()->get('booking.service_id')) {
            return redirect()->route('booking.services')->with('status', 'Pilih layanan dulu ya.');
        }

        $request->session()->put('booking.barber_id', $barber->id);
        $request->session()->forget(['booking.date', 'booking.time']);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.schedule'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk pilih jadwal.');
        }

        return redirect()->route('booking.schedule');
    }

    public function schedule(Request $request): View|RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service']) {
            return redirect()->route('booking.services');
        }

        if (! $selection['capster']) {
            return redirect()->route('booking.capsters');
        }

        [$month, $year, $day] = $this->calendarState($request);

        return view('pages.booking.schedule', [
            'step' => 3,
            'stepRoutes' => $this->stepRoutes(),
            'service' => $this->decorateService($selection['service']),
            'capster' => $this->decorateBarber($selection['capster']),
            'slots' => ['09:00 AM', '10:00 AM', '11:00 AM', '12:00 PM', '01:00 PM', '02:00 PM', '03:00 PM', '04:00 PM'],
            'calendar' => [
                'month' => $month,
                'year' => $year,
                'selectedDay' => $day,
            ],
            'selectedTime' => $selection['time'] ?? '11:00 AM',
        ]);
    }

    public function saveSchedule(Request $request): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['capster']) {
            return redirect()->route('booking.services');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
        ]);

        $request->session()->put('booking.date', $validated['date']);
        $request->session()->put('booking.time', $validated['time']);

        return redirect()->route('booking.payment');
    }

    public function payment(Request $request): View|RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['capster']) {
            return redirect()->route('booking.services');
        }

        if (! $selection['date'] || ! $selection['time']) {
            return redirect()->route('booking.schedule');
        }

        $subtotal = $selection['service']->price;
        $fee = 2000;
        $service = $this->decorateService($selection['service']);
        $barber = $this->decorateBarber($selection['capster']);

        return view('pages.booking.payment', [
            'step' => 4,
            'stepRoutes' => $this->stepRoutes(),
            'payment' => [
                'reservation' => [
                    'service' => $service->name,
                    'capster' => $barber->name,
                    'capster_slug' => $barber->slug,
                    'datetime' => $this->bookingDateTimeLabel($selection['date'], $selection['time']),
                    'duration' => $service->duration_minutes.' Menit',
                    'place' => 'Groomify Buah Batu',
                    'subtotal' => $this->rupiah($subtotal),
                    'fee' => $this->rupiah($fee),
                    'discount' => '- Rp 0',
                    'total' => $this->rupiah($subtotal + $fee),
                    'date_label' => $this->bookingDateLabel($selection['date']),
                    'time_label' => $selection['time'].' WIB',
                    'items' => $service->included_items,
                ],
                'method' => [
                    'name' => 'QRIS',
                    'detail' => 'Anda akan diarahkan ke halaman pembayaran Xendit dengan metode QRIS.',
                    'note' => 'Setelah pembayaran berhasil, status reservasi akan diperbarui otomatis lewat webhook.',
                ],
            ],
        ]);
    }

    public function confirmPayment(Request $request, XenditService $xendit): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['capster'] || ! $selection['date'] || ! $selection['time']) {
            return redirect()->route('booking.services');
        }

        $startsAt = Carbon::parse($selection['date'].' '.$selection['time']);
        $subtotal = $selection['service']->price;
        $fee = 2000;

        try {
            $reservation = DB::transaction(function () use ($request, $selection, $startsAt, $subtotal, $fee, $xendit) {
                $reservation = Reservation::create([
                    'user_id' => $request->user()->id,
                    'service_id' => $selection['service']->id,
                    'barber_id' => $selection['capster']->id,
                    'status' => 'Menunggu Pembayaran',
                    'payment_method' => 'QRIS',
                    'payment_status' => 'Menunggu',
                    'subtotal' => $subtotal,
                    'fee' => $fee,
                    'total' => $subtotal + $fee,
                    'reserved_at' => $startsAt,
                    'ends_at' => (clone $startsAt)->addMinutes($selection['service']->duration_minutes),
                    'note' => 'Reservasi dibuat dari flow booking customer.',
                ]);

                $reservation->load(['service', 'barber', 'user']);

                $transaction = $xendit->createInvoice(
                    $reservation,
                    route('xendit.return'),
                    route('booking.payment')
                );

                $reservation->update($transaction);

                return $reservation->fresh();
            });
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('booking.payment')
                ->with('status', $exception->getMessage());
        }

        $request->session()->forget('booking');
        $request->session()->put('reservation.current_id', $reservation->id);

        return redirect()->away($reservation->payment_url);
    }

    public function reservation(Request $request): View
    {
        $reservationId = $request->session()->get('reservation.current_id');

        $reservation = Reservation::query()
            ->with(['service', 'barber', 'user', 'review'])
            ->where('user_id', $request->user()->id)
            ->when($reservationId, fn ($query) => $query->whereKey($reservationId))
            ->when(! $reservationId, fn ($query) => $query->where('user_id', $request->user()->id)->latest('reserved_at'))
            ->firstOrFail();

        return view('pages.reservations.show', [
            'reservation' => $this->decorateReservation($reservation),
            'canReview' => $this->canReview($reservation),
        ]);
    }

    public function showReservation(Request $request, Reservation $reservation): View
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);

        $reservation->load(['service', 'barber', 'user', 'review']);

        return view('pages.reservations.show', [
            'reservation' => $this->decorateReservation($reservation),
            'canReview' => $this->canReview($reservation),
        ]);
    }

    public function createReview(Request $request, Reservation $reservation): View
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        abort_unless($this->canReview($reservation), 403);

        $reservation->load(['service', 'barber', 'user']);

        return view('pages.reviews.create', [
            'reservation' => $this->decorateReservation($reservation),
        ]);
    }

    public function storeReview(Request $request, Reservation $reservation): RedirectResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        abort_unless($this->canReview($reservation), 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:80'],
            'comment' => ['required', 'string', 'min:8', 'max:500'],
        ]);

        $reservation->review()->updateOrCreate(
            ['reservation_id' => $reservation->id],
            [
                'user_id' => $request->user()->id,
                'service_id' => $reservation->service_id,
                'barber_id' => $reservation->barber_id,
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?: null,
                'comment' => $validated['comment'],
            ],
        );

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('status', 'Review berhasil dikirim.');
    }

    public function history(Request $request): View
    {
        $history = $request->user()->reservations()
            ->with(['service', 'barber', 'review'])
            ->latest('reserved_at')
            ->get()
            ->map(fn (Reservation $reservation) => $this->decorateReservation($reservation));

        return view('pages.history.index', [
            'history' => $history,
            'historyStats' => [
                'total_visits' => $history->count(),
                'points' => $request->user()->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                'member_status' => $request->user()->reservations()->count() >= 4 ? 'Platinum Executive' : 'Gold Member',
            ],
        ]);
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $reservations = $user->reservations()->with('service')->latest('reserved_at')->limit(2)->get();

        return view('pages.profile.show', [
            'profile' => [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'membership' => $user->reservations()->count() >= 4 ? 'Member Platinum' : 'Member Gold',
                'recent_appointments' => $reservations->map(fn (Reservation $reservation) => $this->decorateReservation($reservation)),
                'points' => $user->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                'points_needed' => max(0, 1500 - ($user->reservations()->where('status', 'Selesai')->count() * 50 + 1000)),
                'point_history' => [
                    ['date' => '12 Okt 2024', 'activity' => 'Grooming Executive & Beard Trim', 'points' => '+150'],
                    ['date' => '28 Sep 2024', 'activity' => 'Pembelian Hair Pomade "Strong Hold"', 'points' => '+50'],
                    ['date' => '05 Sep 2024', 'activity' => 'Signature Haircut', 'points' => '+100'],
                    ['date' => '15 Agu 2024', 'activity' => 'Penukaran Voucher Diskon 20%', 'points' => '-500'],
                ],
            ],
        ]);
    }

    private function bookingSelection(Request $request): array
    {
        return [
            'service' => Service::find($request->session()->get('booking.service_id')),
            'capster' => Barber::find($request->session()->get('booking.barber_id')),
            'date' => $request->session()->get('booking.date'),
            'time' => $request->session()->get('booking.time'),
        ];
    }

    private function stepRoutes(): array
    {
        return [
            1 => route('booking.services'),
            2 => route('booking.capsters'),
            3 => route('booking.schedule'),
            4 => route('booking.payment'),
        ];
    }

    private function calendarState(Request $request): array
    {
        $date = $request->session()->get('booking.date');

        if ($date) {
            $parsed = Carbon::parse($date);

            return [(int) $parsed->month - 1, (int) $parsed->year, (int) $parsed->day];
        }

        return [9, 2026, 6];
    }

    private function upcomingReservationFor(int $userId): ?Reservation
    {
        return Reservation::query()
            ->with(['service', 'barber'])
            ->where('user_id', $userId)
            ->where('reserved_at', '>=', now()->subDay())
            ->orderBy('reserved_at')
            ->first();
    }

    private function bookingDateTimeLabel(string $date, string $time): string
    {
        return Carbon::parse($date.' '.$time)->translatedFormat('j M Y, H:i');
    }

    private function bookingDateLabel(string $date): string
    {
        return Carbon::parse($date)->translatedFormat('l, j F Y');
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function canReview(Reservation $reservation): bool
    {
        return $reservation->review()->doesntExist()
            && $reservation->status === 'Selesai'
            && $reservation->reserved_at->isPast();
    }

    private function decorateService(Service $service): Service
    {
        $catalog = $this->serviceCatalog()[$service->slug] ?? [];
        $service->display_price = $catalog['display_price'] ?? $this->rupiah($service->price);
        $service->secondary_price = $catalog['secondary_price'] ?? null;
        $service->included_items = $catalog['included_items'] ?? [$service->description];
        $service->benefit = $catalog['benefit'] ?? $service->description;
        $service->note = $catalog['note'] ?? null;
        $service->is_featured = (bool) ($catalog['is_featured'] ?? false);
        $service->eyebrow = $catalog['eyebrow'] ?? 'Layanan termasuk';
        return $service;
    }

    private function decorateBarber(Barber $barber): Barber
    {
        $profiles = $this->barberProfiles()[$barber->slug] ?? [];
        $barber->headline = $profiles['headline'] ?? $barber->role;
        $barber->experience_label = $profiles['experience_label'] ?? $barber->experience_years.' Tahun Pengalaman';
        $barber->works = $profiles['works'] ?? ['Karya terbaru', 'Konsultasi style', 'Presisi potongan'];
        return $barber;
    }

    private function decorateReservation(Reservation $reservation): Reservation
    {
        $reservation->setRelation('service', $this->decorateService($reservation->service));
        $reservation->setRelation('barber', $this->decorateBarber($reservation->barber));
        $reservation->can_review = $this->canReview($reservation);
        return $reservation;
    }

    private function serviceCatalog(): array
    {
        return [
            'regular-service' => [
                'display_price' => 'Rp 50.000',
                'secondary_price' => null,
                'included_items' => ["Groomy\'s Cut", 'Skin Fade', 'Long Trim'],
                'benefit' => 'Potongan rambut standar berkualitas tinggi untuk penampilan sehari-hari.',
                'note' => 'Catatan: Skin Fade / Long Trim +Rp10.000',
            ],
            'fresh' => [
                'display_price' => 'Rp 110.000',
                'secondary_price' => 'Rp 120.000',
                'included_items' => ['Haircut', 'Face Mask'],
                'benefit' => 'Tampilan bersih, wajah lebih segar, dan meningkatkan rasa percaya diri.',
            ],
            'relax' => [
                'display_price' => 'Rp 135.000',
                'secondary_price' => 'Rp 145.000',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage'],
                'benefit' => 'Pijat kepala untuk relaksasi dan mengurangi stres.',
                'is_featured' => true,
                'note' => 'Best Choice',
            ],
            'complete-grooming' => [
                'display_price' => 'Rp 170.000',
                'secondary_price' => 'Rp 180.000',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage', 'Australian Shaving'],
                'benefit' => 'Perawatan lengkap ala Groomify untuk hasil terbaik.',
            ],
        ];
    }

    private function barberProfiles(): array
    {
        return [
            'oji' => [
                'headline' => 'Senior Capster',
                'experience_label' => '8 Tahun Pengalaman',
                'works' => ['Fade premium', 'Classic look', 'Beard sculpting'],
            ],
            'kiki' => [
                'headline' => 'Artistic Lead',
                'experience_label' => '5 Tahun Pengalaman',
                'works' => ['Pompadour', 'Scissor cut', 'Hair tattoo'],
            ],
            'agung' => [
                'headline' => 'Senior Capster',
                'experience_label' => '12 Tahun Pengalaman',
                'works' => ['Classic cut', 'Hot towel shave', 'Texture trim'],
            ],
            'herdi' => [
                'headline' => 'Executive Specialist',
                'experience_label' => '4 Tahun Pengalaman',
                'works' => ['Buzz cut', 'Color', 'Hair spa'],
            ],
        ];
    }
}
