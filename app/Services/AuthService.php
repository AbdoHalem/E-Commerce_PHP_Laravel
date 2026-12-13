<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final readonly class AuthService
{
    public function register(array $attributes): void
    {
        Auth::login(User::create($attributes));
        session()->regenerate();
    }

    public function authenticate(string $email, string $password, bool $remember): void
    {
        $key = 'login:'.hash('sha256', $email);
        $lock = $key.':locked';

        if (Cache::has($lock)) {
            throw ValidationException::withMessages(['email' => 'Account locked. Please try again in five minutes.']);
        }

        if (! Auth::attempt(compact('email', 'password'), $remember)) {
            if (RateLimiter::hit($key, 300) >= 5) {
                Cache::put($lock, true, 300);
                RateLimiter::clear($key);

                throw ValidationException::withMessages(['email' => 'Account locked. Please try again in five minutes.']);
            }

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        session()->regenerate();
    }

    public function logout(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
