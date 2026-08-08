<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Services\ReservationLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request, ReservationLifecycleService $lifecycle): View
    {
        $today = now();
        $search = trim((string) $request->query('search', ''));
        $this->syncAllReservationStates($lifecycle);
        $recentReservations = $this->applyAdminReservationOrdering($this->reservationListingQuery($search))
            ->limit(6)
            ->get()
            ->map(fn (Reservation $reservation) => $this->decorateReservation($reservation));

        return view('pages.admin.dashboard', [
            'stats' => [
                'total_reservations' => Reservation::query()->count(),
                'waiting_payment' => Reservation::query()
                    ->where('status', 'Menunggu Pembayaran')
                    ->where('payment_status', 'Menunggu')
                    ->count(),
                'completed_today' => Reservation::query()
                    ->whereDate('reserved_at', $today->toDateString())
                    ->where('status', 'Selesai')
                    ->count(),
                'active_barbers' => Barber::query()->count(),
                'services' => Service::query()->count(),
                'reviews' => Review::query()->count(),
            ],
            'recentReservations' => $recentReservations,
            'search' => $search,
        ]);
    }

    public function reservations(Request $request, ReservationLifecycleService $lifecycle): View
    {
        $status = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('search', ''));
        $this->syncAllReservationStates($lifecycle);

        $reservations = $this->applyAdminReservationOrdering($this->reservationListingQuery($search))
            ->when($status !== 'semua', fn ($query) => $query->where('status', $status))
            ->paginate(12)
            ->withQueryString();

        $reservations->setCollection(
            $reservations->getCollection()->map(fn (Reservation $reservation) => $this->decorateReservation($reservation))
        );

        return view('pages.admin.reservations.index', [
            'reservations' => $reservations,
            'activeStatus' => $status,
            'search' => $search,
            'statusOptions' => [
                'semua' => 'Semua',
                'Menunggu Pembayaran' => 'Menunggu Pembayaran',
                'Terkonfirmasi' => 'Terkonfirmasi',
                'Selesai' => 'Selesai',
                'Dibatalkan' => 'Dibatalkan',
            ],
        ]);
    }

    public function showReservation(Reservation $reservation, ReservationLifecycleService $lifecycle): View
    {
        $reservation->load(['user', 'service', 'barber', 'review']);
        $reservation = $lifecycle->sync($reservation);

        return view('pages.admin.reservations.show', [
            'reservation' => $this->decorateReservation($reservation),
        ]);
    }

    public function updateReservationStatus(Request $request, Reservation $reservation, ReservationLifecycleService $lifecycle): RedirectResponse
    {
        $reservation = $lifecycle->sync($reservation);
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:Terkonfirmasi,Selesai,Dibatalkan'],
        ]);

        $resolvedPaymentStatus = $this->resolvedPaymentStatus($reservation);

        if ($validated['status'] === 'Selesai' && $resolvedPaymentStatus !== 'Lunas') {
            return back()->with('status', 'Reservasi belum bisa diselesaikan karena pembayaran belum lunas.');
        }

        if ($resolvedPaymentStatus === 'Lunas' && $reservation->payment_status !== 'Lunas') {
            $reservation->forceFill([
                'payment_status' => 'Lunas',
                'payment_channel_code' => $reservation->payment_channel_code ?: 'QRIS',
            ])->saveQuietly();
        }

        $note = match ($validated['status']) {
            'Terkonfirmasi' => 'Reservasi sudah dikonfirmasi admin.',
            'Selesai' => 'Reservasi sudah ditandai selesai oleh admin.',
            'Dibatalkan' => 'Reservasi dibatalkan oleh admin.',
        };

        $reservation->update([
            'status' => $validated['status'],
            'note' => $note,
        ]);

        return back()->with('status', 'Status reservasi berhasil diperbarui.');
    }

    public function services(): View
    {
        return view('pages.admin.services.index', [
            'services' => Service::query()
                ->withCount(['reservations', 'reviews'])
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function createService(): View
    {
        return view('pages.admin.services.create');
    }

    public function storeService(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:300'],
            'price' => ['required', 'integer', 'min:1'],
            'badge' => ['nullable', 'string', 'max:100'],
        ]);

        Service::query()->create([
            ...$validated,
            'slug' => $this->uniqueSlug(Service::class, $validated['name']),
        ]);

        return back()->with('status', 'Layanan baru berhasil ditambahkan.');
    }

    public function updateService(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:300'],
            'price' => ['required', 'integer', 'min:1'],
            'badge' => ['nullable', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('services', 'slug')->ignore($service->id)],
        ]);

        $service->update($validated);

        return back()->with('status', 'Layanan berhasil diperbarui.');
    }

    public function editService(Service $service): View
    {
        return view('pages.admin.services.edit', [
            'service' => $service,
        ]);
    }

    public function destroyService(Service $service): RedirectResponse
    {
        $service->loadCount(['reservations', 'reviews']);

        if ($service->reservations_count > 0 || $service->reviews_count > 0) {
            return back()->with('status', 'Layanan tidak bisa dihapus karena sudah dipakai di reservasi atau ulasan.');
        }

        $serviceName = $service->name;
        $service->delete();

        return back()->with('status', "Layanan {$serviceName} berhasil dihapus.");
    }

    public function barbers(): View
    {
        return view('pages.admin.barbers.index', [
            'barbers' => Barber::query()
                ->withCount(['reservations', 'reviews'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function createBarber(): View
    {
        return view('pages.admin.barbers.create');
    }

    public function storeBarber(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'string', 'max:255'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'rating' => ['required', 'numeric', 'min:0', 'max:5'],
            'specialty' => ['required', 'string', 'max:255'],
            'availability_note' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:255'],
        ]);

        Barber::query()->create([
            ...$validated,
            'slug' => $this->uniqueSlug(Barber::class, $validated['name']),
        ]);

        return back()->with('status', 'Capster baru berhasil ditambahkan.');
    }

    public function updateBarber(Request $request, Barber $barber): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('barbers', 'slug')->ignore($barber->id)],
            'role' => ['required', 'string', 'max:255'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'rating' => ['required', 'numeric', 'min:0', 'max:5'],
            'specialty' => ['required', 'string', 'max:255'],
            'availability_note' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:255'],
        ]);

        $barber->update($validated);

        return back()->with('status', 'Data capster berhasil diperbarui.');
    }

    public function editBarber(Barber $barber): View
    {
        return view('pages.admin.barbers.edit', [
            'barber' => $barber,
        ]);
    }

    public function destroyBarber(Barber $barber): RedirectResponse
    {
        $barber->loadCount(['reservations', 'reviews']);

        if ($barber->reservations_count > 0 || $barber->reviews_count > 0) {
            return back()->with('status', 'Capster tidak bisa dihapus karena sudah dipakai di reservasi atau ulasan.');
        }

        $barberName = $barber->name;
        $barber->delete();

        return back()->with('status', "Capster {$barberName} berhasil dihapus.");
    }

    public function customers(): View
    {
        return view('pages.admin.customers.index', [
            'customers' => User::query()
                ->where('role', 'customer')
                ->withCount(['reservations', 'reviews'])
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function createCustomer(): View
    {
        return view('pages.admin.customers.create');
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->customerRules());

        if (blank($validated['username'] ?? null)) {
            $validated['username'] = $this->uniqueUsername($validated['name'], $validated['email']);
        }

        User::query()->create([
            ...$validated,
            'role' => 'customer',
        ]);

        return back()->with('status', 'Akun pelanggan baru berhasil ditambahkan.');
    }

    public function editCustomer(User $customer): View
    {
        $this->ensureCustomerAccount($customer);

        return view('pages.admin.customers.edit', [
            'customer' => $customer,
        ]);
    }

    public function updateCustomer(Request $request, User $customer): RedirectResponse
    {
        $this->ensureCustomerAccount($customer);

        $validated = $request->validate($this->customerRules($customer));

        if (blank($validated['username'] ?? null)) {
            $validated['username'] = $this->uniqueUsername($validated['name'], $validated['email'], $customer->id);
        }

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        unset($validated['password_confirmation']);

        $customer->update([
            ...$validated,
            'role' => 'customer',
        ]);

        return back()->with('status', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroyCustomer(User $customer): RedirectResponse
    {
        $this->ensureCustomerAccount($customer);

        $customerName = $customer->name;

        DB::transaction(function () use ($customer): void {
            DB::table('sessions')->where('user_id', $customer->id)->delete();
            DB::table('password_reset_tokens')->where('email', $customer->email)->delete();

            $customer->reviews()->delete();
            $customer->reservations()->delete();
            $customer->delete();
        });

        return back()->with('status', "Akun pelanggan {$customerName} berhasil dihapus.");
    }

    private function uniqueSlug(string $modelClass, string $name): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 2;

        while ($modelClass::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function uniqueUsername(string $name, string $email, ?int $ignoreUserId = null): string
    {
        $base = Str::slug(Str::before($email, '@'));

        if ($base === '') {
            $base = Str::slug($name);
        }

        if ($base === '') {
            $base = 'customer';
        }

        $username = Str::limit($base, 28, '');
        $suffix = 2;

        while (User::query()
            ->when($ignoreUserId, fn ($query) => $query->whereKeyNot($ignoreUserId))
            ->where('username', $username)
            ->exists()) {
            $username = Str::limit($base, 24, '').$suffix;
            $suffix++;
        }

        return $username;
    }

    private function customerRules(?User $customer = null): array
    {
        $passwordRules = $customer
            ? ['nullable', 'confirmed', 'min:8']
            : ['required', 'confirmed', 'min:8'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')->ignore($customer?->id)],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer?->id)],
            'password' => $passwordRules,
        ];
    }

    private function ensureCustomerAccount(User $customer): void
    {
        abort_unless($customer->role === 'customer', 404);
    }

    private function decorateReservation(Reservation $reservation): Reservation
    {
        $resolvedPaymentStatus = $this->resolvedPaymentStatus($reservation);

        if ($resolvedPaymentStatus !== $reservation->payment_status) {
            $reservation->forceFill([
                'payment_status' => $resolvedPaymentStatus,
                'payment_channel_code' => $reservation->payment_channel_code ?: 'QRIS',
            ])->saveQuietly();
        }

        $reservation->display_payment_status = $resolvedPaymentStatus;
        $reservation->can_mark_arrived = $this->canMarkArrived($reservation, $resolvedPaymentStatus);
        $reservation->can_mark_completed = $this->canMarkCompleted($reservation, $resolvedPaymentStatus);
        $reservation->is_fresh = $this->isFreshReservation($reservation, $resolvedPaymentStatus);

        return $reservation;
    }

    private function canMarkArrived(Reservation $reservation, string $resolvedPaymentStatus): bool
    {
        return $resolvedPaymentStatus === 'Lunas'
            && $reservation->status === 'Menunggu Pembayaran';
    }

    private function canMarkCompleted(Reservation $reservation, string $resolvedPaymentStatus): bool
    {
        return $resolvedPaymentStatus === 'Lunas'
            && $reservation->status === 'Terkonfirmasi';
    }

    private function isFreshReservation(Reservation $reservation, string $resolvedPaymentStatus): bool
    {
        return $resolvedPaymentStatus === 'Lunas'
            && $reservation->paid_at !== null
            && $reservation->paid_at->gte(now()->subMinutes(10));
    }

    private function resolvedPaymentStatus(Reservation $reservation): string
    {
        if (in_array($reservation->status, ['Terkonfirmasi', 'Selesai'], true)
            && $reservation->payment_status === 'Menunggu'
        ) {
            return 'Lunas';
        }

        return (string) $reservation->payment_status;
    }

    private function applyAdminReservationOrdering($query)
    {
        return $query
            ->orderByRaw("
                CASE
                    WHEN payment_status = 'Lunas' AND paid_at IS NOT NULL AND paid_at >= ? THEN 0
                    WHEN status IN ('Terkonfirmasi', 'Selesai') AND payment_status = 'Menunggu' AND paid_at IS NOT NULL AND paid_at >= ? THEN 0
                    ELSE 1
                END ASC
            ", [now()->subMinutes(10), now()->subMinutes(10)])
            ->orderByDesc('paid_at')
            ->orderByDesc('id');
    }

    private function reservationListingQuery(string $search)
    {
        return Reservation::query()
            ->with(['user', 'service', 'barber', 'review'])
            ->when($search !== '', function ($query) use ($search) {
                $searchOrderId = null;

                if (Str::startsWith(Str::upper($search), 'GRM-')) {
                    $numericPart = preg_replace('/\D+/', '', $search);
                    $searchOrderId = $numericPart !== '' ? (int) $numericPart : null;
                }

                $query->where(function ($innerQuery) use ($search, $searchOrderId) {
                    $innerQuery
                        ->whereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%"))
                        ->orWhereHas('service', fn ($serviceQuery) => $serviceQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('barber', fn ($barberQuery) => $barberQuery->where('name', 'like', "%{$search}%"))
                        ->orWhere('merchant_order_id', 'like', "%{$search}%");

                    if ($searchOrderId) {
                        $innerQuery->orWhere('id', $searchOrderId);
                    }
                });
            });
    }

    private function syncAllReservationStates(ReservationLifecycleService $lifecycle): void
    {
        $lifecycle->syncMany(
            Reservation::query()
                ->whereIn('status', ['Menunggu Pembayaran', 'Terkonfirmasi'])
                ->get()
        );
    }
}
