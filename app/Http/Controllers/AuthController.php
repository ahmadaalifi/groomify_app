<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(Request $request): View
    {
        return view($this->themeView('login'), [
            'adminIntent' => $this->isAdminLoginIntent($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $adminIntent = $request->boolean('admin_intent') || $this->isAdminLoginIntent($request);
        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (! Auth::attempt([$field => $credentials['login'], 'password' => $credentials['password']], true)) {
            return back()
                ->withErrors(['login' => 'Email, username, atau password tidak cocok.'])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        $user = $request->user();
        $intended = (string) $request->session()->get('url.intended', '');

        if ($user && ! $user->isAdmin() && ($adminIntent || $this->isAdminIntendedUrl($intended))) {
            $request->session()->forget('url.intended');

            return redirect()->route('home');
        }

        if ($user && $user->isAdmin()) {
            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('home'));
    }

    public function register(): View
    {
        return view($this->themeView('register'));
    }

    public function forgotPassword(): View
    {
        return view($this->themeView('forgot-password'));
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        if (config('mail.default') === 'log') {
            return back()
                ->withErrors(['email' => 'Email reset belum bisa dikirim karena mailer aplikasi masih memakai mode log. Aktifkan SMTP asli di file .env terlebih dulu.'])
                ->onlyInput('email');
        }

        try {
            $status = Password::sendResetLink($validated);
        } catch (Throwable $exception) {
            Log::error('Password reset email failed.', [
                'email' => $validated['email'],
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'from' => config('mail.from.address'),
                'message' => $exception->getMessage(),
            ]);

            $message = app()->environment('local')
                ? 'Email reset belum berhasil dikirim. SMTP berkata: '.$exception->getMessage()
                : 'Email reset belum berhasil dikirim. Cek kembali konfigurasi SMTP di file .env, lalu coba lagi.';

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email');
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()
                ->with('status', 'Link reset password sudah dikirim ke email Anda.')
                ->with('reset_password_popup', [
                    'email' => $validated['email'],
                ]);
        }

        return back()
            ->withErrors(['email' => $this->passwordStatusMessage($status)])
            ->onlyInput('email');
    }

    public function resetPassword(string $token, Request $request): View
    {
        return view($this->themeView('reset-password'), [
            'token' => $token,
            'email' => (string) $request->query('email', old('email')),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $status = Password::reset(
            $validated,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Password berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
        }

        return back()
            ->withErrors(['email' => $this->passwordStatusMessage($status)])
            ->withInput($request->only('email'));
    }

    public function persist(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:50', Rule::unique('users', 'username')],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        if (blank($attributes['username'] ?? null)) {
            $attributes['username'] = $this->generateUsername(
                $attributes['name'],
                $attributes['email'],
            );
        }

        User::create($attributes);

        return redirect()
            ->route('login')
            ->with('status', 'Akun berhasil dibuat. Silakan masuk dengan email atau username Anda.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $theme = $this->logoutTheme($request);
        $redirect = $this->logoutRedirect($request);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($theme !== null) {
            $request->session()->put('disc_theme', $theme);
        }

        return redirect()->to($redirect);
    }

    private function passwordStatusMessage(string $status): string
    {
        return match ($status) {
            Password::INVALID_USER => 'Email tidak ditemukan.',
            Password::INVALID_TOKEN => 'Link reset password sudah tidak valid atau kedaluwarsa.',
            Password::RESET_THROTTLED => 'Tunggu sebentar sebelum meminta link reset lagi.',
            default => 'Permintaan reset password belum bisa diproses.',
        };
    }

    private function themeView(string $page): string
    {
        $theme = session('disc_theme', 'steadiness');

        if (! in_array($theme, ['dominance', 'influence', 'steadiness'], true)) {
            $theme = 'steadiness';
        }

        return "themes.{$theme}.pages.auth.{$page}";
    }

    private function logoutTheme(Request $request): ?string
    {
        $theme = $request->session()->get('disc_theme');

        return in_array($theme, ['dominance', 'influence', 'steadiness'], true) ? $theme : null;
    }

    private function isAdminIntendedUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            $path = $url;
        }

        return str_starts_with($path, '/admin');
    }

    private function isAdminLoginIntent(Request $request): bool
    {
        if ($request->boolean('admin_intent')) {
            return true;
        }

        $intended = (string) $request->session()->get('url.intended', '');

        if ($this->isAdminIntendedUrl($intended)) {
            return true;
        }

        $referer = $request->headers->get('referer');

        if (! is_string($referer) || $referer === '') {
            return false;
        }

        $path = parse_url($referer, PHP_URL_PATH);

        return is_string($path) && str_starts_with($path, '/admin');
    }

    private function logoutRedirect(Request $request): string
    {
        $redirect = (string) $request->input('redirect', '');

        if ($redirect !== '' && str_starts_with($redirect, '/')) {
            return $redirect;
        }

        $referer = $request->headers->get('referer');

        if (! is_string($referer) || $referer === '') {
            return route('home');
        }

        $path = parse_url($referer, PHP_URL_PATH);
        $query = parse_url($referer, PHP_URL_QUERY);

        if (! is_string($path) || ! str_starts_with($path, '/')) {
            return route('home');
        }

        return is_string($query) && $query !== ''
            ? $path.'?'.$query
            : $path;
    }

    private function generateUsername(string $name, string $email): string
    {
        $base = Str::of($name)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->value();

        if ($base === '') {
            $base = Str::before($email, '@');
        }

        $base = Str::limit($base, 30, '');
        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = Str::limit($base, 26, '').$suffix;
            $suffix++;
        }

        return $username;
    }
}
