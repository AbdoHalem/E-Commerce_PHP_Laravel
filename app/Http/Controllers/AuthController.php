<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\LogoutRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(): View
    {
        return view('auth.login');
    }

    public function register(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $this->auth->register($request->validated());

        return to_route('catalog.index');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $this->auth->authenticate($request->validated('email'), $request->validated('password'), $request->boolean('remember'));

        return redirect()->intended(route('catalog.index'));
    }

    public function logout(LogoutRequest $request): RedirectResponse
    {
        $this->auth->logout();

        return to_route('catalog.index');
    }
}
