<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('audit.layouts.guest')]
#[Title('Login')]
class Login extends Component
{
    /**
     * Session key of the audit page a guest asked for (set in bootstrap/app.php). Not Laravel's url.intended,
     * which belongs to the certification login in the same session.
     *
     * @var string
     */
    public const INTENDED_URL_KEY = 'audit.url.intended';

    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    /**
     * Accepts a username or an email address, like the reference login form.
     */
    public function authenticate(): void
    {
        $this->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], attributes: [
            'login' => 'username atau email',
        ]);

        $throttleKey = Str::transliterate(Str::lower($this->login).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'login' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($throttleKey).' detik.',
            ]);
        }

        $field = filter_var($this->login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [$field => trim($this->login), 'password' => $this->password, 'is_active' => true];

        if (! Auth::guard('audit')->attempt($credentials, $this->remember)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'login' => 'Username/email atau password salah, atau akun sedang nonaktif.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        $this->redirect($this->intendedAuditUrl());
    }

    /**
     * The audit page the auditor tried to open before logging in, or the audit home.
     */
    private function intendedAuditUrl(): string
    {
        $home = route('audit.home');
        $intended = session()->pull(self::INTENDED_URL_KEY);

        return is_string($intended) && str_starts_with($intended, $home) ? $intended : $home;
    }

    /**
     * Quick-fill buttons for the demo accounts, available only in the local environment.
     */
    public function fillDemo(string $role): void
    {
        abort_unless(app()->isLocal(), 404);

        [$this->login, $this->password] = $role === 'admin'
            ? ['admin', 'admin123']
            : ['auditor', 'auditor123'];

        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.auth.login', [
            'showDemo' => app()->isLocal(),
        ]);
    }
}
