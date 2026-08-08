<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Services\ReservationLifecycleService;
use App\Services\XenditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class GroomifyController extends Controller
{
    public function switchTheme(Request $request, string $theme): RedirectResponse
    {
        abort_unless(in_array($theme, $this->discThemes(), true), 404);

        $request->session()->put('disc_theme', $theme);

        $redirect = $request->query('redirect');

        if (! is_string($redirect) || ! str_starts_with($redirect, '/')) {
            return redirect()->route('home');
        }

        return redirect($redirect);
    }

    public function home(Request $request): View
    {
        $theme = $this->discTheme($request);
        [$services, $capsters, $liveQueue] = match ($theme) {
            'dominance' => [
                $this->themeServices('dominance'),
                $this->themeBarbers('dominance'),
                $this->dominanceQueueSnapshot(),
            ],
            'influence' => [
                $this->themeServices('influence'),
                $this->themeBarbers('influence'),
                $this->queueSnapshot(),
            ],
            default => [
                Service::query()->orderBy('id')->limit(4)->get()->map(fn (Service $service) => $this->decorateService($service)),
                Barber::query()->withCount('reviews')->withAvg('reviews', 'rating')->orderBy('sort_order')->limit(4)->get()->map(fn (Barber $barber) => $this->decorateBarber($barber)),
                $this->queueSnapshot(),
            ],
        };
        $featuredReviews = Review::query()
            ->with(['user', 'barber', 'service'])
            ->latest()
            ->limit(3)
            ->get();

        return view($this->themeView($theme, 'pages.home'), [
            'services' => $services,
            'capsters' => $capsters,
            'featuredReviews' => $featuredReviews,
            'reviewAverage' => number_format((float) Review::query()->avg('rating'), 1),
            'reviewCount' => Review::query()->count(),
            'liveQueue' => $liveQueue,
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

    public function liveStatus(Request $request): JsonResponse
    {
        $theme = $this->discTheme($request);
        $capsters = $this->themeBarbers($theme === 'dominance' ? 'dominance' : 'steadiness')
            ->map(fn (Barber $barber) => [
                'id' => $barber->id,
                'slug' => $barber->slug,
                'isBusy' => (bool) $barber->is_busy,
                'label' => $barber->availability_label,
                'note' => $barber->availability_note,
            ])
            ->values();

        return response()->json([
            'queue' => $theme === 'dominance' ? $this->dominanceQueueSnapshot() : $this->queueSnapshot(),
            'capsters' => $capsters,
        ]);
    }

    public function bookingAvailability(): JsonResponse
    {
        $barberIds = Barber::query()
            ->orderBy('sort_order')
            ->limit(4)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return response()->json($this->availabilityPayload($barberIds));
    }

    public function services(Request $request, ReservationLifecycleService $lifecycle): View|RedirectResponse
    {
        if (! $request->user()) {
            $request->session()->put('url.intended', $request->getRequestUri());

            return redirect()->route('login')->with('status', 'Masuk dulu untuk lanjut booking.');
        }

        return match ($this->discTheme($request)) {
            'dominance' => $this->dominanceServicesView($request),
            'influence' => $this->influenceServicesView($request),
            default => $this->steadinessServicesView($request, $lifecycle),
        };
    }

    public function submitBooking(Request $request, XenditService $xendit): RedirectResponse
    {
        return match ($this->discTheme($request)) {
            'dominance' => $this->reserveFromForm($request, $xendit),
            'influence' => $this->saveBookingSelection($request),
            default => redirect()->route('booking.services'),
        };
    }

    public function selectService(Request $request, Service $service): RedirectResponse
    {
        if ($this->discTheme($request) === 'influence') {
            return redirect()->route('booking.services', ['service_id' => $service->id]);
        }

        $request->session()->put('booking.service_id', $service->id);
        $request->session()->forget(['booking.barber_id', 'booking.date', 'booking.time']);

        if (! $request->user()) {
            $request->session()->put('url.intended', $this->bookingServicesStepUrl('capster'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk lanjut booking.');
        }

        return redirect()->to($this->bookingServicesStepUrl('capster'));
    }

    public function capsters(Request $request): RedirectResponse
    {
        if ($this->discTheme($request) === 'influence') {
            return redirect()->route('booking.services');
        }

        return redirect()->to($this->bookingServicesStepUrl('capster'));
    }

    public function selectCapster(Request $request, Barber $barber): RedirectResponse
    {
        if ($this->discTheme($request) === 'influence') {
            return redirect()->route('booking.services', ['capster_id' => $barber->id]);
        }

        if (! $request->session()->get('booking.service_id')) {
            return redirect()->route('booking.services')->with('status', 'Pilih layanan dulu ya.');
        }

        $request->session()->put('booking.barber_id', $barber->id);
        $request->session()->forget(['booking.date', 'booking.time']);

        if (! $request->user()) {
            $request->session()->put('url.intended', $this->bookingServicesStepUrl('jadwal'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk pilih jadwal.');
        }

        return redirect()->to($this->bookingServicesStepUrl('jadwal'));
    }

    public function schedule(Request $request): RedirectResponse
    {
        if ($this->discTheme($request) === 'influence') {
            return redirect()->route('booking.services');
        }

        return redirect()->to($this->bookingServicesStepUrl('jadwal'));
    }

    public function saveBookingSelection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'capster_id' => ['nullable', 'exists:barbers,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
        ]);

        $startsAt = $this->bookingStartsAt($validated['date'], $validated['time']);

        if (! $this->isStartTimeStillBookable($startsAt)) {
            return back()->with('error', 'Waktu reservasi yang dipilih telah lewat. Silakan pilih waktu lain.')->withInput();
        }

        $barberId = $validated['capster_id'] ? (int) $validated['capster_id'] : null;

        if ($barberId) {
            if ($this->hasExactTimeConflict($barberId, $startsAt)) {
                return back()->with('error', 'Jadwal ini sudah dipesan oleh pelanggan lain. Silakan pilih waktu yang berbeda.')->withInput();
            }
        } elseif ($this->allBarbersBusyAt($startsAt)) {
            return back()->with('error', 'Semua capster kami sedang penuh pada jadwal tersebut. Silakan pilih waktu yang berbeda.')->withInput();
        }

        $request->session()->put('booking', [
            'service_id' => (int) $validated['service_id'],
            'barber_id' => $barberId,
            'date' => $validated['date'],
            'time' => $validated['time'],
        ]);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.payment'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk menyimpan reservasi.');
        }

        return redirect()->route('booking.payment');
    }

    private function reserveFromForm(Request $request, XenditService $xendit): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'barber_id' => ['required', 'exists:barbers,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'string'],
        ]);

        $service = Service::query()->findOrFail((int) $validated['service_id']);
        $startsAt = $this->bookingStartsAt($validated['date'], $validated['time']);
        $endsAt = (clone $startsAt)->addMinutes((int) $service->duration_minutes);

        if (! $this->isStartTimeStillBookable($startsAt)) {
            return back()->with('error', 'Waktu reservasi yang dipilih telah lewat. Silakan pilih waktu lain.')->withInput();
        }

        if (! $this->isWithinOperatingHours($startsAt, $endsAt)) {
            return back()->with('error', 'Jadwal yang dipilih berada di luar jam operasional barbershop.')->withInput();
        }

        if ($this->hasScheduleConflict((int) $validated['barber_id'], $startsAt, $endsAt)) {
            return back()->with('error', 'Jadwal capster ini sudah terisi pada jam tersebut. Silakan pilih waktu lain.')->withInput();
        }

        $request->session()->put('booking', [
            'service_id' => (int) $validated['service_id'],
            'barber_id' => (int) $validated['barber_id'],
            'date' => $validated['date'],
            'time' => $validated['time'],
        ]);

        if (! $request->user()) {
            $request->session()->put('url.intended', route('booking.payment'));

            return redirect()->route('login')->with('status', 'Masuk dulu untuk menyelesaikan reservasi.');
        }

        return $this->completeDominanceBooking($request, $xendit);
    }

    public function saveSchedule(Request $request, XenditService $xendit): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['capster']) {
            return redirect()->route('booking.services');
        }

        $minimumDate = $this->bookingMinimumDate($request->input('client_date'))->toDateString();

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:'.$minimumDate],
            'time' => ['required', 'string'],
        ]);

        $request->session()->put('booking.date', $validated['date']);
        $request->session()->put('booking.time', $validated['time']);

        $startsAt = $this->bookingStartsAt($validated['date'], $validated['time']);
        $endsAt = (clone $startsAt)->addMinutes((int) $selection['service']->duration_minutes);
        $subtotal = $selection['service']->price;
        $charges = $this->reservationChargeBreakdown((int) $subtotal);

        if (! $this->isStartTimeStillBookable($startsAt)) {
            return back()->with('error', 'Waktu reservasi yang dipilih telah lewat. Silakan pilih waktu lain.')->withInput();
        }

        if (! $this->isWithinOperatingHours($startsAt, $endsAt)) {
            return back()->with('error', 'Jadwal yang dipilih berada di luar jam operasional barbershop.')->withInput();
        }

        if ($this->hasScheduleConflict((int) $selection['capster']->id, $startsAt, $endsAt)) {
            return back()->with('error', 'Jadwal capster ini sudah terisi pada jam tersebut. Silakan pilih waktu lain.')->withInput();
        }

        try {
            $reservation = DB::transaction(function () use ($request, $selection, $startsAt, $subtotal, $charges, $xendit) {
                $reservation = Reservation::query()->create([
                    'user_id' => $request->user()->id,
                    'service_id' => $selection['service']->id,
                    'barber_id' => $selection['capster']->id,
                    'status' => 'Menunggu Pembayaran',
                    'payment_method' => 'QRIS',
                    'payment_status' => 'Menunggu',
                    'subtotal' => $subtotal,
                    'fee' => $charges['fee'],
                    'total' => $charges['total'],
                    'reserved_at' => $startsAt,
                    'ends_at' => (clone $startsAt)->addMinutes((int) $selection['service']->duration_minutes),
                    'note' => 'Draft reservasi dibuat dan menunggu pembayaran QRIS.',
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
                ->route('booking.services', ['step' => 'jadwal'])
                ->with('status', $exception->getMessage());
        }

        $request->session()->forget('booking');
        $request->session()->put('reservation.current_id', $reservation->id);

        return redirect()->route('booking.payment');
    }

    public function currentPayment(Request $request, ReservationLifecycleService $lifecycle, XenditService $xendit): View|RedirectResponse
    {
        $action = trim((string) $request->input('action', $request->query('action', '')));
        $requestedReservationId = (int) $request->input('reservation', $request->query('reservation', 0));

        if ($requestedReservationId > 0) {
            $requestedReservation = Reservation::query()
                ->whereKey($requestedReservationId)
                ->where('user_id', $request->user()->id)
                ->first();

            if ($requestedReservation) {
                $request->session()->put('reservation.current_id', $requestedReservation->id);
            }
        }

        if ($action === 'cancel' && $request->isMethod('post')) {
            return $this->cancelCurrentPayment($request, $lifecycle);
        }

        if ($action === 'continue') {
            return $this->confirmCurrentPayment($request, $lifecycle, $xendit);
        }

        if (
            $this->discTheme($request) === 'dominance'
            && $request->session()->has('booking.service_id')
            && $requestedReservationId === 0
            && $action === ''
        ) {
            return $this->completeDominanceBooking($request, $xendit);
        }

        if (
            $this->discTheme($request) === 'influence'
            && $request->session()->has('booking.service_id')
            && $requestedReservationId === 0
            && $action === ''
        ) {
            return $this->completeInfluenceBooking($request, $xendit);
        }

        $reservationId = $request->session()->get('reservation.current_id');

        if ($reservationId) {
            $reservation = Reservation::query()
                ->whereKey($reservationId)
                ->where('user_id', $request->user()->id)
                ->first();

            if ($reservation) {
                return $this->renderPaymentPage($request, $reservation, $lifecycle);
            }
        }

        $reservation = $this->latestPendingReservation($request->user()->id, $lifecycle);

        if ($reservation) {
            $request->session()->put('reservation.current_id', $reservation->id);

            return $this->renderPaymentPage($request, $reservation, $lifecycle);
        }

        return redirect()->route('history.index')->with('status', 'Belum ada draft pembayaran aktif.');
    }

    public function payment(Request $request, Reservation $reservation, ReservationLifecycleService $lifecycle): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfReservationNotOwnedByUser($request, $reservation)) {
            return $redirect;
        }

        $request->session()->put('reservation.current_id', $reservation->id);

        return $this->renderPaymentPage($request, $reservation, $lifecycle);
    }

    public function confirmCurrentPayment(Request $request, ReservationLifecycleService $lifecycle, XenditService $xendit): RedirectResponse
    {
        $requestedReservationId = (int) $request->input('reservation', $request->query('reservation', 0));
        $reservationId = $requestedReservationId > 0
            ? $requestedReservationId
            : $request->session()->get('reservation.current_id');

        $reservation = $reservationId
            ? Reservation::query()
                ->whereKey($reservationId)
                ->where('user_id', $request->user()->id)
                ->first()
            : null;

        if (! $reservation) {
            $reservation = $this->latestCancellableReservation($request->user()->id, $lifecycle);
        }

        if (! $reservation) {
            return redirect()
                ->route('history.index')
                ->with('status', 'Draft pembayaran yang dipilih sudah tidak tersedia.');
        }

        $request->session()->put('reservation.current_id', $reservation->id);

        return $this->confirmPayment($request, $reservation, $lifecycle, $xendit);
    }

    public function cancelCurrentPayment(Request $request, ReservationLifecycleService $lifecycle): RedirectResponse
    {
        $requestedReservationId = (int) $request->input('reservation', $request->query('reservation', 0));
        $reservationId = $requestedReservationId > 0
            ? $requestedReservationId
            : $request->session()->get('reservation.current_id');

        $reservation = $reservationId
            ? Reservation::query()
                ->whereKey($reservationId)
                ->where('user_id', $request->user()->id)
                ->first()
            : null;

        if (! $reservation) {
            $reservation = $this->latestCancellableReservation($request->user()->id, $lifecycle);
        }

        Log::info('Cancel current payment request resolved.', [
            'requested_reservation_id' => $requestedReservationId,
            'session_reservation_current_id' => $request->session()->get('reservation.current_id'),
            'authenticated_user_id' => $request->user()?->id,
            'resolved_reservation_id' => $reservation?->id,
            'resolved_reservation_user_id' => $reservation?->user_id,
            'resolved_reservation_status' => $reservation?->status,
            'resolved_payment_status' => $reservation?->payment_status,
            'request_url' => $request->fullUrl(),
        ]);

        if (! $reservation) {
            return redirect()
                ->route('history.index')
                ->with('status', 'Draft pembayaran yang dipilih sudah tidak tersedia.');
        }

        $request->session()->put('reservation.current_id', $reservation->id);

        return $this->cancelPayment($request, $reservation, $lifecycle);
    }

    public function confirmPayment(Request $request, Reservation $reservation, ReservationLifecycleService $lifecycle, XenditService $xendit): RedirectResponse
    {
        if ($redirect = $this->redirectIfReservationNotOwnedByUser($request, $reservation)) {
            return $redirect;
        }

        $reservation->load(['service', 'barber', 'user']);
        $reservation = $lifecycle->sync($reservation);
        $reservation = $this->applyReservationCharges($reservation);

        if ($reservation->payment_status === 'Lunas') {
            return redirect()->route('reservations.show', $reservation)->with('status', 'Pembayaran reservasi ini sudah lunas.');
        }

        if (! $reservation->canContinuePayment()) {
            return redirect()->route('booking.payment', ['reservation' => $reservation->id])->with('status', 'Waktu pembayaran draft ini sudah habis atau reservasi sudah dibatalkan.');
        }

        try {
            // Always refresh the invoice URL so the customer is sent to the latest active QRIS checkout.
            $transaction = $xendit->createInvoice(
                $reservation,
                route('xendit.return'),
                route('booking.payment')
            );

            $reservation->update($transaction);
            $reservation = $reservation->fresh();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('booking.payment')
                ->with('status', $exception->getMessage());
        }

        return redirect()->away($reservation->payment_url);
    }

    public function cancelPayment(Request $request, Reservation $reservation, ReservationLifecycleService $lifecycle): RedirectResponse
    {
        if ((int) $reservation->user_id !== (int) $request->user()->id) {
            $fallbackReservation = $this->latestCancellableReservation($request->user()->id, $lifecycle);

            if ($fallbackReservation && $fallbackReservation->canBeCancelledByCustomer()) {
                $reservation = $fallbackReservation;
            }
        }

        if ($redirect = $this->redirectIfReservationNotOwnedByUser($request, $reservation)) {
            return $redirect;
        }

        $reservation = $lifecycle->sync($reservation);

        if (! $reservation->canBeCancelledByCustomer()) {
            return redirect()->route('reservations.show', $reservation)->with('status', 'Reservasi ini sudah tidak bisa dibatalkan.');
        }

        $reservation->forceFill([
            'status' => 'Dibatalkan',
            'payment_status' => $reservation->payment_status === 'Lunas' ? 'Lunas' : 'Dibatalkan',
            'note' => 'Reservasi dibatalkan oleh customer dari halaman reservasi.',
        ])->save();

        if ((int) $request->session()->get('reservation.current_id') === $reservation->id) {
            $request->session()->forget('reservation.current_id');
        }

        return redirect()
            ->route('history.index')
            ->with('status', 'Reservasi berhasil dibatalkan.');
    }

    private function redirectIfReservationNotOwnedByUser(Request $request, Reservation $reservation): ?RedirectResponse
    {
        if ((int) $reservation->user_id === (int) $request->user()->id) {
            return null;
        }

        Log::warning('Reservation ownership mismatch detected.', [
            'reservation_id' => $reservation->id,
            'reservation_user_id' => $reservation->user_id,
            'authenticated_user_id' => $request->user()?->id,
            'session_reservation_current_id' => $request->session()->get('reservation.current_id'),
            'request_url' => $request->fullUrl(),
        ]);

        if ((int) $request->session()->get('reservation.current_id') === $reservation->id) {
            $request->session()->forget('reservation.current_id');
        }

        return redirect()
            ->route('history.index')
            ->with('status', 'Draft pembayaran yang dipilih sudah tidak tersedia.');
    }

    public function reservation(Request $request, ReservationLifecycleService $lifecycle): View
    {
        $reservationId = $request->session()->get('reservation.current_id');

        $reservation = Reservation::query()
            ->with(['service', 'barber', 'user', 'review'])
            ->where('user_id', $request->user()->id)
            ->when($reservationId, fn ($query) => $query->whereKey($reservationId))
            ->when(! $reservationId, fn ($query) => $query->where('user_id', $request->user()->id)->latest())
            ->firstOrFail();

        $reservation = $this->decorateReservation($lifecycle->sync($reservation));

        if ($reservation->can_continue_payment) {
            $request->session()->put('reservation.current_id', $reservation->id);
        }

        return view($this->customerPageView($this->discTheme($request), 'pages.reservations.show'), [
            'reservation' => $reservation,
            'canReview' => $this->canReview($reservation),
        ]);
    }

    public function showReservation(Request $request, string $reservationId, ReservationLifecycleService $lifecycle): View|RedirectResponse
    {
        $reservation = Reservation::query()
            ->with(['service', 'barber', 'user', 'review'])
            ->where('user_id', $request->user()->id)
            ->whereKey($reservationId)
            ->first();

        if (! $reservation) {
            return redirect()
                ->route('reservations.current')
                ->with('status', 'Reservasi tersebut tidak ditemukan atau tidak lagi tersedia. Menampilkan reservasi aktif Anda.');
        }

        $reservation = $this->decorateReservation($lifecycle->sync($reservation));

        if ($reservation->can_continue_payment) {
            $request->session()->put('reservation.current_id', $reservation->id);
        }

        return view($this->customerPageView($this->discTheme($request), 'pages.reservations.show'), [
            'reservation' => $reservation,
            'canReview' => $this->canReview($reservation),
        ]);
    }

    public function createReview(Request $request, string $reservationId, ReservationLifecycleService $lifecycle): View|RedirectResponse
    {
        $reservation = Reservation::query()
            ->with(['service', 'barber', 'user', 'review'])
            ->where('user_id', $request->user()->id)
            ->whereKey($reservationId)
            ->first();

        if (! $reservation) {
            return redirect()
                ->route('reservations.current')
                ->with('status', 'Reservasi untuk diberi ulasan tidak ditemukan. Menampilkan reservasi aktif Anda.');
        }

        $reservation = $lifecycle->sync($reservation);
        $reviewSubmitted = (int) $request->session()->get('review_submitted_reservation_id') === $reservation->id
            && $reservation->review()->exists();
        abort_unless($this->canReview($reservation) || $reviewSubmitted, 403);

        if ($this->discTheme($request) === 'influence') {
            return redirect()->to(route('reservations.show', $reservation).'#review-panel');
        }

        return view($this->customerPageView($this->discTheme($request), 'pages.reviews.create'), [
            'reservation' => $this->decorateReservation($reservation),
            'reviewSubmitted' => $reviewSubmitted,
        ]);
    }

    public function storeReview(Request $request, string $reservationId, ReservationLifecycleService $lifecycle): RedirectResponse
    {
        $reservation = Reservation::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($reservationId)
            ->first();

        if (! $reservation) {
            return redirect()
                ->route('reservations.current')
                ->with('status', 'Reservasi untuk diberi ulasan tidak ditemukan. Menampilkan reservasi aktif Anda.');
        }

        $reservation = $lifecycle->sync($reservation);
        abort_unless($this->canReview($reservation), 403);
        $theme = $this->discTheme($request);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'comment' => ['required', 'string', 'min:8', 'max:500'],
        ]);

        $reservation->review()->updateOrCreate(
            ['reservation_id' => $reservation->id],
            [
                'user_id' => $request->user()->id,
                'service_id' => $reservation->service_id,
                'barber_id' => $reservation->barber_id,
                'rating' => $validated['rating'],
                'title' => $validated['title'] ?? null,
                'comment' => $validated['comment'],
            ],
        );

        $this->syncBarberReviewRating((int) $reservation->barber_id);

        if ($theme === 'influence') {
            return redirect()
                ->to(route('reservations.show', $reservation).'#review-panel')
                ->with('status', 'Ulasan berhasil dikirim.');
        }

        if ($theme === 'steadiness') {
            $redirectTo = (string) $request->input('redirect_to', '');

            if ($redirectTo !== '' && str_starts_with($redirectTo, url('/'))) {
                return redirect()
                    ->to($redirectTo)
                    ->with('status', 'Ulasan berhasil dikirim.');
            }
        }

        return redirect()
            ->route('reservations.review.create', $reservation)
            ->with('review_submitted_reservation_id', $reservation->id);
    }

    public function history(Request $request, ReservationLifecycleService $lifecycle): View
    {
        $theme = $this->discTheme($request);
        $history = $lifecycle->syncMany(
            $request->user()->reservations()
            ->with(['service', 'barber', 'review'])
            ->latest()
            ->orderByDesc('id')
            ->get()
        )
            ->map(fn (Reservation $reservation) => $this->decorateReservation($reservation));

        $stats = [
            'active' => $history->filter(fn (Reservation $reservation) => ! in_array($reservation->status, ['Selesai', 'Dibatalkan'], true))->count(),
            'done' => $history->where('status', 'Selesai')->count(),
            'cancelled' => $history->where('status', 'Dibatalkan')->count(),
        ];

        $search = strtolower(trim((string) $request->query('search', '')));
        $status = trim((string) $request->query('status', ''));
        $barberId = (int) $request->query('barber_id', 0);

        $history = $history->filter(function (Reservation $reservation) use ($search, $status, $barberId): bool {
            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    $reservation->service->name,
                    $reservation->service->display_name ?? '',
                    $reservation->barber->name,
                    $reservation->barber->display_name ?? '',
                    $reservation->barber->detail_name ?? '',
                ]));

                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }

            if ($barberId > 0 && (int) $reservation->barber_id !== $barberId) {
                return false;
            }

            return match ($status) {
                'aktif' => ! in_array($reservation->status, ['Selesai', 'Dibatalkan'], true),
                'selesai' => $reservation->status === 'Selesai',
                'batal' => $reservation->status === 'Dibatalkan',
                default => true,
            };
        })->values();

        return view($this->customerPageView($theme, 'pages.history.index'), [
            'history' => $history,
            'stats' => $stats,
            'historyStats' => [
                'total_visits' => $history->count(),
                'points' => $request->user()->reservations()->where('status', 'Selesai')->count() * 50 + 1000,
                'member_status' => $request->user()->reservations()->count() >= 4 ? 'Platinum Executive' : 'Gold Member',
            ],
        ]);
    }

    public function profile(Request $request): View
    {
        $theme = $this->discTheme($request);
        $user = $request->user();
        $reservations = $user->reservations()->with('service')->latest()->limit(2)->get();

        return view($this->customerPageView($theme, 'pages.profile.show'), [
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

    private function discThemes(): array
    {
        return ['dominance', 'influence', 'steadiness'];
    }

    private function discTheme(Request $request): string
    {
        $theme = $request->session()->get('disc_theme', 'steadiness');

        return in_array($theme, $this->discThemes(), true) ? $theme : 'steadiness';
    }

    private function themeView(string $theme, string $view): string
    {
        return "themes.{$theme}.{$view}";
    }

    private function customerPageView(string $theme, string $view, ?string $fallbackTheme = 'steadiness'): string
    {
        $candidate = $this->themeView($theme, $view);

        if (view()->exists($candidate)) {
            return $candidate;
        }

        if ($fallbackTheme !== null) {
            $fallback = $this->themeView($fallbackTheme, $view);

            if (view()->exists($fallback)) {
                return $fallback;
            }
        }

        return $view;
    }

    private function dominanceServicesView(Request $request): View
    {
        $services = $this->themeServices('dominance');
        $rawCapsters = $this->themeBarbers('dominance');
        $selectedServiceId = $request->old('service_id')
            ? (int) $request->old('service_id')
            : (int) $request->session()->get('booking.service_id');
        $selectedBarberId = $request->old('barber_id')
            ? (int) $request->old('barber_id')
            : (int) $request->session()->get('booking.barber_id');
        $date = $request->old('date') ?? $request->session()->get('booking.date');
        $time = $request->old('time') ?? $request->session()->get('booking.time');
        $selectedService = $selectedServiceId ? $services->firstWhere('id', $selectedServiceId) : null;
        $selectedDate = $date ? Carbon::parse($date, config('app.timezone')) : $this->bookingMinimumDate();
        $slots = $this->bookingSlots($selectedDate);
        $time = in_array($time, $slots, true) && $this->isSlotStillBookable($selectedDate, (string) $time) ? $time : null;
        $startsAt = $date && $time ? $this->bookingStartsAt($date, $time) : null;
        $endsAt = $startsAt && $selectedService
            ? (clone $startsAt)->addMinutes((int) $selectedService->duration_minutes)
            : null;
        $capsters = $this->themeBarbers('dominance', $startsAt, $endsAt);
        $selectedBarber = $selectedBarberId ? $capsters->firstWhere('id', $selectedBarberId) : null;

        return view($this->themeView('dominance', 'pages.booking.services'), [
            'services' => $services,
            'capsters' => $capsters,
            'selectedService' => $selectedService,
            'selectedBarber' => $selectedBarber,
            'selectedDate' => $selectedDate,
            'selectedTime' => $time,
            'slots' => $slots,
            'busySlots' => $selectedBarber && $selectedService
                ? $this->busySlotsFor((int) $selectedBarber->id, $selectedDate, (int) $selectedService->duration_minutes)
                : [],
            'availability' => $this->availabilityPayload($rawCapsters->pluck('id')->map(fn ($id) => (int) $id)->all()),
            'operatingHours' => $this->operatingHours(),
            'calendar' => [
                'month' => (int) $selectedDate->month - 1,
                'year' => (int) $selectedDate->year,
                'selectedDay' => (int) $selectedDate->day,
            ],
        ]);
    }

    private function influenceServicesView(Request $request): View
    {
        if (! $request->old()) {
            $request->session()->forget('booking');
        }

        if ($request->has('service_id')) {
            $request->session()->put('booking.service_id', (int) $request->query('service_id'));
        }

        if ($request->has('capster_id')) {
            $capsterId = $request->query('capster_id');
            $request->session()->put('booking.barber_id', $capsterId === '' ? null : (int) $capsterId);
        }

        if ($request->has('date')) {
            $request->session()->put('booking.date', $request->query('date'));
        }

        if ($request->has('time')) {
            $request->session()->put('booking.time', $request->query('time'));
        }

        $selectedServiceId = $request->old('service_id')
            ? (int) $request->old('service_id')
            : (int) $request->session()->get('booking.service_id');
        $selectedCapsterId = $request->old('capster_id') !== null
            ? ($request->old('capster_id') === '' ? null : (int) $request->old('capster_id'))
            : $request->session()->get('booking.barber_id');
        $selectedTime = $request->old('time') ?? $request->session()->get('booking.time');
        $selectedDateString = $this->calendarState($request);
        $selectedDate = Carbon::parse($selectedDateString, config('app.timezone'));
        [$month, $year, $day] = $this->influenceCalendarState($request);
        $selectedDay = ($request->old('date') || $request->session()->has('booking.date')) ? $day : null;
        $validSlots = $this->bookingSlots($selectedDate);
        $slots = $validSlots;
        $selectedTime = in_array($selectedTime, $validSlots, true) && $this->isSlotStillBookable($selectedDate, (string) $selectedTime) ? $selectedTime : null;

        $bookedSlots = Reservation::query()
            ->whereIn('status', ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'])
            ->get(['id', 'barber_id', 'reserved_at'])
            ->map(fn (Reservation $reservation) => [
                'capster_id' => $reservation->barber_id,
                'date' => $reservation->reserved_at->format('Y-m-d'),
                'time' => $reservation->reserved_at->format('H:i'),
            ]);

        return view($this->themeView('influence', 'pages.booking.services'), [
            'services' => $this->themeServices('influence'),
            'capsters' => $this->themeBarbers('influence'),
            'slots' => $slots,
            'calendar' => ['month' => $month, 'year' => $year, 'selectedDay' => $selectedDay],
            'selectedServiceId' => $selectedServiceId ?: null,
            'selectedCapsterId' => $selectedCapsterId,
            'selectedTime' => $selectedTime,
            'bookedSlots' => $bookedSlots,
            'operatingHours' => $this->operatingHours(),
            'allSlots' => $this->displayBookingSlots(),
        ]);
    }

    private function steadinessServicesView(Request $request, ReservationLifecycleService $lifecycle): View
    {
        $services = $this->themeServices('steadiness');
        $capsters = $this->themeBarbers('steadiness');
        $selectedServiceId = (int) $request->session()->get('booking.service_id');
        $selectedCapsterId = (int) $request->session()->get('booking.barber_id');
        $selectedDateString = $this->calendarState($request);
        $selectedDate = Carbon::parse($selectedDateString, config('app.timezone'));
        $selectedService = $selectedServiceId ? $services->firstWhere('id', $selectedServiceId) : null;
        $selectedCapster = $selectedCapsterId ? $capsters->firstWhere('id', $selectedCapsterId) : null;
        $validSlots = $this->bookingSlots($selectedDate);
        $slots = $validSlots;
        $busySlots = $selectedCapster && $selectedService
            ? $this->busySlotsFor((int) $selectedCapster->id, $selectedDate, (int) $selectedService->duration_minutes)
            : [];
        $selectedTime = $request->session()->get('booking.time');
        $selectedTime = in_array($selectedTime, $validSlots, true)
            && $this->isSlotStillBookable($selectedDate, (string) $selectedTime)
            && ! in_array((string) $selectedTime, $busySlots, true)
            ? $selectedTime
            : collect($validSlots)->first(fn (string $slot) => $this->isSlotStillBookable($selectedDate, $slot) && ! in_array($slot, $busySlots, true));
        $currentDraft = $request->user()
            ? $this->latestPendingReservation($request->user()->id, $lifecycle)
            : null;

        if ($currentDraft) {
            $currentDraft = $this->decorateReservation($currentDraft);
        }

        return view($this->themeView('steadiness', 'pages.booking.services'), [
            'services' => $services,
            'capsters' => $capsters,
            'selectedService' => $selectedService,
            'selectedCapster' => $selectedCapster,
            'selectedTime' => $selectedTime,
            'slots' => $slots,
            'busySlots' => $busySlots,
            'availability' => $this->availabilityPayload($capsters->pluck('id')->map(fn ($id) => (int) $id)->all()),
            'currentDraft' => $currentDraft,
            'step' => $this->bookingStep([
                'service' => $selectedService,
                'capster' => $selectedCapster,
                'date' => $request->session()->get('booking.date'),
                'time' => $request->session()->get('booking.time'),
            ]),
            'stepRoutes' => $this->stepRoutes($currentDraft),
            'calendar' => [
                'month' => (int) $selectedDate->month - 1,
                'year' => (int) $selectedDate->year,
                'selectedDay' => (int) $selectedDate->day,
                'selectedDate' => $selectedDate->toDateString(),
                'selectedDateLabel' => $selectedDate->translatedFormat('d F Y'),
                'minDate' => $this->bookingMinimumDate()->toDateString(),
                'operatingHours' => $this->operatingHours(),
                'allSlots' => $this->displayBookingSlots(),
            ],
        ]);
    }

    private function themeServices(string $theme)
    {
        $catalog = match ($theme) {
            'dominance' => $this->dominanceServiceCatalog(),
            'influence' => $this->influenceServiceCatalog(),
            default => $this->serviceCatalog(),
        };

        return Service::query()
            ->orderBy('id')
            ->limit($theme === 'influence' ? 4 : 4)
            ->get()
            ->map(function (Service $service) use ($catalog) {
                $item = clone $service;
                $profile = $catalog[$service->slug] ?? [];
                $item->name = $profile['name'] ?? $item->name;
                $item->display_name = $profile['display_name'] ?? ($profile['name'] ?? $item->name);
                $item->display_price = $profile['display_price'] ?? $this->rupiah((int) $item->price);
                $item->secondary_price = $profile['secondary_price'] ?? null;
                $item->short_price = $profile['short_price'] ?? str_replace(['Rp ', '.'], ['Rp', ''], (string) $item->display_price);
                $item->display_duration = (string) ($profile['display_duration'] ?? $item->duration_minutes);
                $item->duration_minutes = (int) ($profile['display_duration'] ?? $item->duration_minutes);
                $item->included_items = $profile['included_items'] ?? [$item->description];
                $item->benefit = $profile['benefit'] ?? $item->description;
                $item->note = $profile['note'] ?? null;
                $item->is_featured = (bool) ($profile['is_featured'] ?? false);
                $item->eyebrow = $profile['eyebrow'] ?? 'Layanan termasuk';

                return $item;
            });
    }

    private function themeBarbers(string $theme, ?Carbon $startsAt = null, ?Carbon $endsAt = null)
    {
        $barbers = Barber::query()
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderBy('sort_order')
            ->get()
            ->keyBy('slug');

        $profiles = match ($theme) {
            'dominance' => $this->dominanceBarberProfiles(),
            'influence' => $this->influenceCapsterProfiles(),
            default => $this->barberProfiles(),
        };

        return $barbers
            ->values()
            ->map(function (Barber $barber) use ($profiles, $theme, $startsAt, $endsAt) {
                $item = clone $barber;
                $profile = $profiles[$item->slug] ?? [];
                $item->display_name = $profile['display_name'] ?? $item->name;
                $item->detail_name = $profile['detail_name'] ?? $item->display_name;
                $item->name = $profile['display_name'] ?? $item->name;
                $item->headline = $profile['headline'] ?? $item->role;
                $item->experience_years = (int) preg_replace('/\D+/', '', (string) ($profile['experience_label'] ?? $item->experience_years));
                $item->experience_label = $profile['experience_label'] ?? $item->experience_years.' Tahun Pengalaman';
                $item->works = $profile['works'] ?? ['Karya terbaru', 'Konsultasi style', 'Presisi potongan'];
                $stats = $this->barberReviewStats($item);
                $item->average_rating = $stats['average_rating'];
                $item->reviews_count = $stats['reviews_count'];
                $item->rating = $stats['average_rating'];

                if ($theme === 'dominance') {
                    $currentReservation = $startsAt && $endsAt
                        ? null
                        : Reservation::query()
                            ->where('barber_id', $item->id)
                            ->whereNotIn('status', $this->closedReservationStatuses())
                            ->where('payment_status', 'Lunas')
                            ->where('reserved_at', '<=', now(config('app.timezone')))
                            ->where('ends_at', '>', now(config('app.timezone')))
                            ->first();

                    $isBusy = $startsAt && $endsAt
                        ? $this->hasScheduleConflict((int) $item->id, $startsAt, $endsAt)
                        : (bool) $currentReservation;

                    $item->is_busy = $isBusy;
                    $item->availability_label = $isBusy
                        ? 'SEDANG MELAYANI'
                        : ($startsAt ? 'TERSEDIA DI JAM INI' : 'TERSEDIA SEKARANG');
                    $item->availability_note = $currentReservation
                        ? 'Selesai sekitar '.$currentReservation->ends_at->format('H:i').' WIB'
                        : ($isBusy ? 'Pilih jam atau capster lain' : 'Siap menerima reservasi');
                } else {
                    $item->is_busy = false;
                    $item->availability_label = 'Tersedia';
                    $item->availability_note = trim((string) $item->availability_note) !== '' ? $item->availability_note : 'Siap menerima reservasi hari ini.';
                }

                return $item;
            });
    }

    private function dominanceQueueSnapshot(): array
    {
        $nowJakarta = now()->timezone(config('app.timezone'));
        $startOfDay = (clone $nowJakarta)->startOfDay();
        $endOfDay = (clone $nowJakarta)->endOfDay();

        $openReservations = Reservation::query()
            ->whereNotIn('status', $this->closedReservationStatuses())
            ->where('payment_status', 'Lunas')
            ->whereBetween('reserved_at', [$startOfDay, $endOfDay]);

        $activeCount = (clone $openReservations)
            ->where('reserved_at', '<=', $nowJakarta)
            ->where('ends_at', '>', $nowJakarta)
            ->count();

        $waitingCount = (clone $openReservations)
            ->where('reserved_at', '>', $nowJakarta)
            ->count();

        $activeMinutes = (clone $openReservations)
            ->where('reserved_at', '<=', $nowJakarta)
            ->where('ends_at', '>', $nowJakarta)
            ->get()
            ->sum(fn (Reservation $reservation) => max(0, (int) ceil($nowJakarta->diffInMinutes($reservation->ends_at, false))));

        $waitingMinutes = (clone $openReservations)
            ->where('reserved_at', '>', $nowJakarta)
            ->get()
            ->sum(fn (Reservation $reservation) => max(0, (int) ceil($reservation->reserved_at->diffInMinutes($reservation->ends_at, false))));

        $estimatedMinutes = $activeMinutes + $waitingMinutes;

        return [
            'estimated_wait' => $estimatedMinutes.'mnt',
            'waiting_count' => str_pad((string) ($activeCount + $waitingCount), 2, '0', STR_PAD_LEFT),
            'status_label' => $activeCount > 0 ? 'SIBUK' : 'AKTIF',
            'active_count' => $activeCount,
            'waiting_today_count' => $waitingCount,
        ];
    }

    private function influenceCalendarState(Request $request): array
    {
        $selectedDate = Carbon::parse($this->calendarState($request), config('app.timezone'));

        return [(int) $selectedDate->month - 1, (int) $selectedDate->year, (int) $selectedDate->day];
    }

    private function completeInfluenceBooking(Request $request, XenditService $xendit): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['date'] || ! $selection['time']) {
            return redirect()->route('booking.services');
        }

        $startsAt = Carbon::parse($selection['date'].' '.$selection['time'], config('app.timezone'));
        $endsAt = (clone $startsAt)->addMinutes((int) $selection['service']->duration_minutes);

        if (! $this->isStartTimeStillBookable($startsAt)) {
            return redirect()->route('booking.services')->with('status', 'Waktu reservasi yang Anda pilih telah lewat. Silakan pilih waktu lain.');
        }

        if (! $this->isWithinOperatingHours($startsAt, $endsAt)) {
            return redirect()->route('booking.services')->with('error', 'Jadwal yang dipilih berada di luar jam operasional barbershop.');
        }

        $subtotal = (int) $selection['service']->price;
        $charges = $this->reservationChargeBreakdown($subtotal);

        try {
            $reservation = DB::transaction(function () use ($request, $selection, $startsAt, $subtotal, $charges, $xendit) {
                $barberId = $selection['capster']?->id;

                if ($barberId) {
                    if ($this->hasExactTimeConflict((int) $barberId, $startsAt)) {
                        throw new \RuntimeException('Jadwal ini sudah dipesan oleh pelanggan lain. Silakan pilih waktu yang berbeda.');
                    }
                } else {
                    $barberId = $this->firstAvailableBarberId($startsAt);

                    if (! $barberId) {
                        throw new \RuntimeException('Semua capster kami sedang penuh pada jadwal tersebut. Silakan pilih waktu yang berbeda.');
                    }
                }

                $reservation = Reservation::query()->create([
                    'user_id' => $request->user()->id,
                    'service_id' => $selection['service']->id,
                    'barber_id' => $barberId,
                    'status' => 'Menunggu Pembayaran',
                    'payment_method' => 'QRIS',
                    'payment_status' => 'Menunggu',
                    'subtotal' => $subtotal,
                    'fee' => $charges['fee'],
                    'total' => $charges['total'],
                    'reserved_at' => $startsAt,
                    'ends_at' => (clone $startsAt)->addMinutes((int) $selection['service']->duration_minutes),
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
                ->route('booking.services')
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget('booking');
        $request->session()->put('reservation.current_id', $reservation->id);

        return redirect()->route('booking.payment', ['reservation' => $reservation->id]);
    }

    private function completeDominanceBooking(Request $request, XenditService $xendit): RedirectResponse
    {
        $selection = $this->bookingSelection($request);

        if (! $selection['service'] || ! $selection['capster'] || ! $selection['date'] || ! $selection['time']) {
            return redirect()->route('booking.services');
        }

        $startsAt = Carbon::parse($selection['date'].' '.$selection['time'], config('app.timezone'));
        $endsAt = (clone $startsAt)->addMinutes((int) $selection['service']->duration_minutes);

        if (! $this->isStartTimeStillBookable($startsAt)) {
            return redirect()->route('booking.services')->with('status', 'Waktu reservasi yang Anda pilih telah lewat. Silakan pilih waktu lain.');
        }

        if (! $this->isWithinOperatingHours($startsAt, $endsAt)) {
            return redirect()->route('booking.services')->with('error', 'Jadwal yang dipilih berada di luar jam operasional barbershop.');
        }

        try {
            $reservation = DB::transaction(function () use ($request, $selection, $startsAt, $endsAt, $xendit) {
                $barberId = (int) $selection['capster']->id;

                if ($this->hasScheduleConflict($barberId, $startsAt, $endsAt)) {
                    throw new \RuntimeException('Jadwal capster ini sudah terisi pada jam tersebut. Silakan pilih waktu lain.');
                }

                $existingDraft = Reservation::query()
                    ->where('user_id', $request->user()->id)
                    ->where('service_id', $selection['service']->id)
                    ->where('barber_id', $barberId)
                    ->where('status', 'Menunggu Pembayaran')
                    ->where('payment_status', 'Menunggu')
                    ->where('reserved_at', $startsAt)
                    ->latest('id')
                    ->first();

                if ($existingDraft) {
                    $existingDraft->load(['service', 'barber', 'user']);

                    return $existingDraft;
                }

                $subtotal = (int) $selection['service']->price;
                $charges = $this->reservationChargeBreakdown($subtotal);

                $reservation = Reservation::query()->create([
                    'user_id' => $request->user()->id,
                    'service_id' => $selection['service']->id,
                    'barber_id' => $barberId,
                    'status' => 'Menunggu Pembayaran',
                    'payment_method' => 'QRIS',
                    'payment_status' => 'Menunggu',
                    'subtotal' => $subtotal,
                    'fee' => $charges['fee'],
                    'total' => $charges['total'],
                    'reserved_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'note' => 'Reservasi dibuat dari flow dominance customer.',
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
                ->route('booking.services')
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget('booking');
        $request->session()->put('reservation.current_id', $reservation->id);

        return redirect()->route('booking.payment');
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

    private function stepRoutes(?Reservation $reservation = null): array
    {
        return [
            1 => route('booking.services').'#step-layanan',
            2 => route('booking.services').'#step-capster',
            3 => route('booking.services').'#step-jadwal',
            4 => $reservation ? route('booking.payment', ['reservation' => $reservation->id]) : route('booking.services').'#step-jadwal',
        ];
    }

    private function bookingServicesStepUrl(string $step): string
    {
        $anchor = match ($step) {
            'capster' => 'step-capster',
            'jadwal' => 'step-jadwal',
            default => 'step-layanan',
        };

        return route('booking.services', ['step' => $step]).'#'.$anchor;
    }

    private function bookingStep(array $selection): int
    {
        if ($selection['date'] && $selection['time']) {
            return 3;
        }

        if ($selection['capster']) {
            return 2;
        }

        return 1;
    }

    private function calendarState(Request $request): string
    {
        $date = $request->session()->get('booking.date');
        $today = $this->bookingMinimumDate();

        if ($date) {
            $selectedDate = Carbon::parse($date);

            return $selectedDate->lessThan($today)
                ? $today->toDateString()
                : $selectedDate->toDateString();
        }

        return $today->toDateString();
    }

    private function bookingMinimumDate(?string $clientDate = null): Carbon
    {
        $serverDate = Carbon::now(config('app.timezone'))->startOfDay();

        if (! is_string($clientDate) || trim($clientDate) === '') {
            return $serverDate;
        }

        try {
            $browserDate = Carbon::parse($clientDate, config('app.timezone'))->startOfDay();
        } catch (Throwable) {
            return $serverDate;
        }

        if (abs($browserDate->diffInDays($serverDate, false)) > 1) {
            return $serverDate;
        }

        return $browserDate->lessThan($serverDate) ? $browserDate : $serverDate;
    }

    private function renderPaymentPage(Request $request, Reservation $reservation, ReservationLifecycleService $lifecycle): View
    {
        $reservation->load(['service', 'barber', 'user', 'review']);
        $reservation = $this->applyReservationCharges($lifecycle->sync($reservation));
        $reservation = $this->decorateReservation($reservation);
        $theme = $this->discTheme($request);

        $request->session()->put('reservation.current_id', $reservation->id);

        return view($this->customerPageView($theme, 'pages.booking.payment'), [
            'step' => 4,
            'stepRoutes' => $this->stepRoutes($reservation),
            'reservation' => $reservation,
            'payment' => $theme === 'dominance' ? $this->dominancePaymentPayload($reservation) : null,
        ]);
    }

    private function bookingSlots(?Carbon $date = null): array
    {
        $date ??= now(config('app.timezone'));
        [$openHour, $lastBookingHour] = $this->operatingRange($date);
        $slots = [];

        for ($hour = $openHour; $hour <= $lastBookingHour; $hour++) {
            $slotStartsAt = $date->copy()->setTime($hour, 0);

            $slots[] = $slotStartsAt->format('H:i');
        }

        return $slots;
    }

    private function displayBookingSlots(): array
    {
        return range(9, 20);
    }

    private function bookingStartsAt(string $date, string $time): Carbon
    {
        return Carbon::parse($date.' '.$time, config('app.timezone'));
    }

    private function operatingHours(): array
    {
        return [
            'sunday' => [
                'start' => 9,
                'end' => 19,
                'last_booking' => 18,
                'label' => 'Minggu : 09.00 - 19.00',
            ],
            'other' => [
                'start' => 10,
                'end' => 21,
                'last_booking' => 20,
                'label' => 'Senin - Sabtu : 10.00 - 21.00',
            ],
        ];
    }

    private function isStartTimeStillBookable(Carbon $startsAt): bool
    {
        return $startsAt->greaterThan(now(config('app.timezone')));
    }

    private function isSlotStillBookable(Carbon $date, string $slot): bool
    {
        return $this->isStartTimeStillBookable($this->bookingStartsAt($date->toDateString(), $slot));
    }

    private function operatingRange(Carbon $date): array
    {
        $hours = $this->operatingHours()[$date->isSunday() ? 'sunday' : 'other'];

        return [(int) $hours['start'], (int) $hours['last_booking'], (int) $hours['end']];
    }

    private function isWithinOperatingHours(Carbon $startsAt, Carbon $endsAt): bool
    {
        [$openHour, , $closeHour] = $this->operatingRange($startsAt);
        $opensAt = $startsAt->copy()->setTime($openHour, 0);
        $closesAt = $startsAt->copy()->setTime($closeHour, 0);

        return $startsAt->greaterThanOrEqualTo($opensAt)
            && $startsAt->lessThanOrEqualTo($closesAt);
    }

    private function activeReservationStatuses(): array
    {
        return ['Menunggu Pembayaran', 'Lunas', 'Terkonfirmasi', 'Selesai'];
    }

    private function closedReservationStatuses(): array
    {
        return ['Selesai', 'Dibatalkan'];
    }

    private function hasScheduleConflict(int $barberId, Carbon $startsAt, Carbon $endsAt): bool
    {
        return Reservation::query()
            ->where('barber_id', $barberId)
            ->whereNotIn('status', $this->closedReservationStatuses())
            ->where('reserved_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }

    private function hasExactTimeConflict(int $barberId, Carbon $startsAt): bool
    {
        return Reservation::query()
            ->where('barber_id', $barberId)
            ->where('reserved_at', $startsAt)
            ->whereIn('status', $this->activeReservationStatuses())
            ->exists();
    }

    private function allBarbersBusyAt(Carbon $startsAt): bool
    {
        $busyBarberIds = Reservation::query()
            ->where('reserved_at', $startsAt)
            ->whereIn('status', $this->activeReservationStatuses())
            ->pluck('barber_id')
            ->filter()
            ->unique();

        return $busyBarberIds->count() >= Barber::query()->count();
    }

    private function firstAvailableBarberId(Carbon $startsAt): ?int
    {
        $busyBarberIds = Reservation::query()
            ->where('reserved_at', $startsAt)
            ->whereIn('status', $this->activeReservationStatuses())
            ->pluck('barber_id')
            ->filter()
            ->all();

        return Barber::query()
            ->when($busyBarberIds !== [], fn ($query) => $query->whereNotIn('id', $busyBarberIds))
            ->orderBy('sort_order')
            ->value('id');
    }

    private function busySlotsFor(int $barberId, Carbon $date, int $durationMinutes): array
    {
        return collect($this->bookingSlots($date))
            ->filter(function (string $slot) use ($barberId, $date, $durationMinutes): bool {
                $startsAt = $this->bookingStartsAt($date->toDateString(), $slot);
                $endsAt = (clone $startsAt)->addMinutes($durationMinutes);

                return ! $this->isWithinOperatingHours($startsAt, $endsAt)
                    || $this->hasScheduleConflict($barberId, $startsAt, $endsAt);
            })
            ->values()
            ->all();
    }

    private function availabilityPayload(array $barberIds): array
    {
        $busy = Reservation::query()
            ->with('service')
            ->whereIn('barber_id', $barberIds)
            ->whereNotIn('status', $this->closedReservationStatuses())
            ->where('ends_at', '>=', now(config('app.timezone'))->subDay())
            ->orderBy('reserved_at')
            ->get()
            ->map(fn (Reservation $reservation) => [
                'barberId' => (int) $reservation->barber_id,
                'date' => $reservation->reserved_at->toDateString(),
                'start' => $reservation->reserved_at->format('H:i'),
                'end' => $reservation->ends_at->format('H:i'),
                'status' => $reservation->status,
                'label' => $reservation->service?->name ?? 'Reservasi',
            ])
            ->values()
            ->all();

        return [
            'busy' => $busy,
            'operatingHours' => $this->operatingHours(),
        ];
    }

    private function queueSnapshot(): array
    {
        $openReservations = Reservation::query()
            ->whereNotIn('status', $this->closedReservationStatuses())
            ->where('payment_status', 'Lunas')
            ->whereBetween('reserved_at', [
                now(config('app.timezone'))->startOfDay(),
                now(config('app.timezone'))->endOfDay(),
            ]);

        $now = now(config('app.timezone'));

        $activeCount = (clone $openReservations)
            ->where('reserved_at', '<=', $now)
            ->where('ends_at', '>', $now)
            ->count();

        $waitingCount = (clone $openReservations)
            ->where('reserved_at', '>', $now)
            ->count();

        $estimatedMinutes = max(0, ($activeCount * 20) + ($waitingCount * 35));

        return [
            'status_label' => $activeCount > 0 ? 'Sedang berjalan' : ($waitingCount > 0 ? 'Antrean aktif' : 'Langsung tersedia'),
            'estimated_wait' => $estimatedMinutes > 0 ? $estimatedMinutes.' menit' : 'Tanpa antre',
            'waiting_count' => $waitingCount,
        ];
    }

    private function upcomingReservationFor(int $userId): ?Reservation
    {
        return Reservation::query()
            ->with(['service', 'barber'])
            ->where('user_id', $userId)
            ->where('payment_status', 'Lunas')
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
            && $reservation->status === 'Selesai';
    }

    private function decorateService(Service $service): Service
    {
        $catalog = $this->serviceCatalog()[$service->slug] ?? [];
        $service->display_price = $catalog['display_price'] ?? $this->rupiah($service->price);
        $service->secondary_price = $catalog['secondary_price'] ?? null;
        $service->display_name = $catalog['display_name'] ?? $service->name;
        $service->display_duration = (string) $service->duration_minutes;
        $service->short_price = $catalog['short_price'] ?? str_replace(['Rp ', '.'], ['Rp', ''], $service->display_price);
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
        $availabilityNote = trim((string) ($barber->availability_note ?? ''));
        $isBusy = str_contains(strtolower($availabilityNote), 'penuh')
            || str_contains(strtolower($availabilityNote), 'sibuk')
            || str_contains(strtolower($availabilityNote), 'booked');
        $stats = $this->barberReviewStats($barber);

        $barber->headline = $profiles['headline'] ?? $barber->role;
        $barber->display_name = $profiles['display_name'] ?? $barber->name;
        $barber->experience_label = $profiles['experience_label'] ?? $barber->experience_years.' Tahun Pengalaman';
        $barber->works = $profiles['works'] ?? ['Karya terbaru', 'Konsultasi style', 'Presisi potongan'];
        $barber->reviews_count = $stats['reviews_count'];
        $barber->average_rating = $stats['average_rating'];
        $barber->rating = $stats['average_rating'];
        $barber->is_busy = $isBusy;
        $barber->availability_label = $profiles['availability_label'] ?? ($isBusy ? 'Slot padat' : 'Tersedia');
        $barber->availability_note = $availabilityNote !== ''
            ? $availabilityNote
            : ($isBusy ? 'Jadwal hari ini hampir penuh.' : 'Siap menerima reservasi hari ini.');
        return $barber;
    }

    private function barberReviewStats(Barber $barber): array
    {
        $reviewsCount = $barber->reviews_count;
        $reviewsAverage = $barber->reviews_avg_rating;

        if ($reviewsCount === null || $reviewsAverage === null) {
            $aggregate = Review::query()
                ->where('barber_id', $barber->id)
                ->selectRaw('COUNT(*) as reviews_count, AVG(rating) as reviews_avg_rating')
                ->first();

            $reviewsCount = (int) ($aggregate?->reviews_count ?? 0);
            $reviewsAverage = $aggregate?->reviews_avg_rating;
        }

        return [
            'reviews_count' => (int) ($reviewsCount ?? 0),
            'average_rating' => $reviewsAverage !== null ? round((float) $reviewsAverage, 1) : round((float) $barber->rating, 1),
        ];
    }

    private function syncBarberReviewRating(int $barberId): void
    {
        $aggregate = Review::query()
            ->where('barber_id', $barberId)
            ->selectRaw('AVG(rating) as reviews_avg_rating')
            ->first();

        if (! $aggregate || $aggregate->reviews_avg_rating === null) {
            return;
        }

        Barber::query()
            ->whereKey($barberId)
            ->update(['rating' => round((float) $aggregate->reviews_avg_rating, 1)]);
    }

    private function decorateReservation(Reservation $reservation): Reservation
    {
        $reservation = $this->applyReservationCharges($reservation);
        $reservation->setRelation('service', $this->decorateService($reservation->service));
        $reservation->setRelation('barber', $this->decorateBarber($reservation->barber));
        $reservation->can_review = $this->canReview($reservation);
        $reservation->payment_deadline_at = $reservation->paymentDeadlineAt();
        $reservation->payment_seconds_left = $reservation->paymentSecondsLeft();
        $reservation->service_seconds_left = $reservation->serviceSecondsUntilStart();
        $reservation->can_continue_payment = $reservation->canContinuePayment();
        return $reservation;
    }

    private function dominancePaymentPayload(Reservation $reservation): array
    {
        $reservation = $this->applyReservationCharges($reservation);

        return [
            'reservation' => [
                'service' => $reservation->service->display_name ?? $reservation->service->name,
                'subtotal' => $this->formatRupiah($reservation->subtotal),
                'date_label' => $reservation->reserved_at->translatedFormat('l, d F Y'),
                'time_label' => $reservation->reserved_at->format('H:i').' - '.$reservation->ends_at->format('H:i').' WIB',
                'duration' => ($reservation->service->duration_minutes ?? 0).' Menit',
                'capster_slug' => $reservation->barber->slug,
                'capster' => $reservation->barber->detail_name ?? $reservation->barber->name,
                'place' => 'Groomify Barbershop, Permata Buah Batu',
                'total' => $this->formatRupiah($reservation->total),
                'service_fee' => $this->formatRupiah($reservation->service_fee_amount),
                'platform_fee' => $this->formatRupiah($reservation->platform_fee_amount),
                'platform_fee_percent' => $reservation->platform_fee_percent,
            ],
        ];
    }

    private function reservationChargeBreakdown(int $subtotal): array
    {
        $serviceFee = 2000;
        $platformFee = (int) ceil($subtotal * 0.11);
        $fee = $serviceFee + $platformFee;

        return [
            'service_fee' => $serviceFee,
            'platform_fee' => $platformFee,
            'platform_fee_percent' => 11,
            'fee' => $fee,
            'total' => $subtotal + $fee,
        ];
    }

    private function applyReservationCharges(Reservation $reservation): Reservation
    {
        $charges = $this->reservationChargeBreakdown((int) $reservation->subtotal);

        if ((int) $reservation->fee !== $charges['fee'] || (int) $reservation->total !== $charges['total']) {
            $reservation->forceFill([
                'fee' => $charges['fee'],
                'total' => $charges['total'],
            ])->saveQuietly();
            $reservation->refresh();
        }

        return $reservation;
    }

    private function formatRupiah(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    private function latestPendingReservation(int $userId, ?ReservationLifecycleService $lifecycle = null): ?Reservation
    {
        $reservation = Reservation::query()
            ->with(['service', 'barber', 'user', 'review'])
            ->where('user_id', $userId)
            ->where('status', 'Menunggu Pembayaran')
            ->where('payment_status', 'Menunggu')
            ->latest('id')
            ->first();

        if (! $reservation) {
            return null;
        }

        return $lifecycle?->sync($reservation) ?? $reservation;
    }

    private function latestCancellableReservation(int $userId, ?ReservationLifecycleService $lifecycle = null): ?Reservation
    {
        $reservations = Reservation::query()
            ->with(['service', 'barber', 'user', 'review'])
            ->where('user_id', $userId)
            ->whereIn('status', ['Menunggu Pembayaran', 'Terkonfirmasi'])
            ->where('payment_status', '!=', 'Lunas')
            ->latest('id')
            ->limit(5)
            ->get();

        foreach ($reservations as $reservation) {
            $reservation = $lifecycle?->sync($reservation) ?? $reservation;

            if ($reservation->canBeCancelledByCustomer()) {
                return $reservation;
            }
        }

        return null;
    }

    private function dominanceServiceCatalog(): array
    {
        return [
            'regular-service' => [
                'display_name' => 'Groomify Cut',
                'display_price' => 'IDR 50k',
                'secondary_price' => null,
                'short_price' => '50k',
                'display_duration' => 45,
                'included_items' => ['Groomify Cut', 'Skin Fade', 'Long Trim'],
                'benefit' => 'Potongan rambut presisi dengan clipper dan gunting diikuti dengan keramas dan styling yang menyegarkan.',
                'note' => 'Skin Fade / Long Trim +10',
            ],
            'fresh' => [
                'display_name' => 'Fresh Cut',
                'display_price' => 'IDR 110k',
                'secondary_price' => null,
                'short_price' => '110k',
                'display_duration' => 60,
                'included_items' => ['Haircut', 'Face Mask'],
                'benefit' => 'Potongan khas ditambah rapikan janggut presisi dengan sentuhan handuk hangat.',
            ],
            'relax' => [
                'display_name' => 'Relax',
                'display_price' => 'IDR 135k',
                'secondary_price' => null,
                'short_price' => '135k',
                'display_duration' => 90,
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage'],
                'benefit' => 'Potongan rambut lengkap, pijat kepala, scrub wajah, dan cukur pisau lipat.',
                'is_featured' => true,
                'note' => 'Best Choice',
            ],
            'complete-grooming' => [
                'display_name' => 'Complete Grooming',
                'display_price' => 'IDR 170k',
                'secondary_price' => null,
                'short_price' => '170k',
                'display_duration' => 120,
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage', 'Australian Shaving'],
                'benefit' => 'Restorasi utama. Penataan gaya lengkap, terapi kulit, dan perawatan tangan.',
            ],
        ];
    }

    private function influenceServiceCatalog(): array
    {
        return [
            'regular-service' => [
                'name' => 'Regular Service',
                'display_name' => 'Regular Service',
                'display_price' => 'Rp 50.000',
                'secondary_price' => null,
                'short_price' => 'Rp50K',
                'included_items' => ["Groomy's Cut", 'Skin Fade', 'Long Trim'],
                'benefit' => 'Potongan rambut standar berkualitas tinggi untuk penampilan sehari-hari.',
                'note' => 'Catatan: Skin Fade / Long Trim +Rp10.000',
            ],
            'fresh' => [
                'name' => 'Fresh',
                'display_name' => 'Fresh',
                'display_price' => 'Rp 110.000',
                'secondary_price' => 'Rp 120.000',
                'short_price' => 'Rp110K',
                'included_items' => ['Haircut', 'Face Mask'],
                'benefit' => 'Tampilan bersih, wajah lebih segar, dan meningkatkan rasa percaya diri.',
            ],
            'relax' => [
                'name' => 'Relax',
                'display_name' => 'Relax',
                'display_price' => 'Rp 135.000',
                'secondary_price' => 'Rp 145.000',
                'short_price' => 'Rp135K',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage'],
                'benefit' => 'Pijat kepala untuk relaksasi dan mengurangi stres.',
                'is_featured' => true,
                'note' => 'Best Choice',
            ],
            'complete-grooming' => [
                'name' => 'Complete Grooming',
                'display_name' => 'Complete Grooming',
                'display_price' => 'Rp 170.000',
                'secondary_price' => 'Rp 180.000',
                'short_price' => 'Rp170K',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage', 'Australian Shaving'],
                'benefit' => 'Perawatan lengkap ala Groomify untuk hasil terbaik.',
            ],
        ];
    }

    private function dominanceBarberProfiles(): array
    {
        return [
            'oji' => [
                'display_name' => 'OJI',
                'detail_name' => 'OJI',
                'headline' => 'Senior Capster',
                'experience_label' => '8 Tahun Pengalaman',
                'works' => ['Fade premium', 'Classic look', 'Beard sculpting'],
            ],
            'kiki' => [
                'display_name' => 'KIKI',
                'detail_name' => 'KIKI',
                'headline' => 'Artistic Lead',
                'experience_label' => '5 Tahun Pengalaman',
                'works' => ['Pompadour', 'Scissor cut', 'Hair tattoo'],
            ],
            'agung' => [
                'display_name' => 'AGUNG',
                'detail_name' => 'AGUNG',
                'headline' => 'Senior Capster',
                'experience_label' => '12 Tahun Pengalaman',
                'works' => ['Classic cut', 'Hot towel shave', 'Texture trim'],
            ],
            'herdi' => [
                'display_name' => 'HERDI',
                'detail_name' => 'HERDI',
                'headline' => 'Executive Specialist',
                'experience_label' => '4 Tahun Pengalaman',
                'works' => ['Buzz cut', 'Color', 'Hair spa'],
            ],
        ];
    }

    private function influenceCapsterProfiles(): array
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

    private function serviceCatalog(): array
    {
        return [
            'regular-service' => [
                'display_name' => 'Regular Service',
                'display_price' => 'Rp 50.000',
                'short_price' => 'Rp50K',
                'secondary_price' => null,
                'included_items' => ["Groomy's Cut", 'Skin Fade', 'Long Trim'],
                'benefit' => 'Potongan rapi untuk kebutuhan harian.',
                'note' => 'Catatan: Skin Fade / Long Trim +Rp10.000',
            ],
            'fresh' => [
                'display_name' => 'Fresh',
                'display_price' => 'Rp 110.000',
                'short_price' => 'Rp110K',
                'secondary_price' => 'Rp 120.000',
                'included_items' => ['Haircut', 'Face Mask'],
                'benefit' => 'Tampil lebih bersih dan segar.',
            ],
            'relax' => [
                'display_name' => 'Relax',
                'display_price' => 'Rp 135.000',
                'short_price' => 'Rp135K',
                'secondary_price' => 'Rp 145.000',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage'],
                'benefit' => 'Lebih rileks setelah sesi selesai.',
                'is_featured' => true,
                'note' => 'Best Choice',
            ],
            'complete-grooming' => [
                'display_name' => 'Complete Grooming',
                'display_price' => 'Rp 170.000',
                'short_price' => 'Rp170K',
                'secondary_price' => 'Rp 180.000',
                'included_items' => ['Haircut', 'Face Mask', 'Head Massage', 'Australian Shaving'],
                'benefit' => 'Paket lengkap untuk hasil maksimal.',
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
