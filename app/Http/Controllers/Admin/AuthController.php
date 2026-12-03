<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 60;

    public function showLogin(): View
    {
        return view('admin.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $key = $request->throttleKey();

        // Защита от перебора: 5 неудачных попыток для пары «логин + IP» → блокировка на 60 секунд
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return $this->lockedOut($request, RateLimiter::availableIn($key));
        }

        $credentials = [
            'login' => $request->validated('login'),
            'password' => $request->validated('password'),
        ];

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                return $this->lockedOut($request, RateLimiter::availableIn($key));
            }

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Неверный логин или пароль.']);
        }

        RateLimiter::clear($key);          // успешный вход сбрасывает счётчик
        $request->session()->regenerate(); // новый идентификатор сессии (защита от фиксации сессии)

        return redirect()->intended(route('admin.polls.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function lockedOut(LoginRequest $request, int $seconds): RedirectResponse
    {
        return back()->withInput($request->only('login'))
            ->withErrors(['login' => "Слишком много неудачных попыток. Повторите через {$seconds} сек."])
            ->with('lockout_seconds', $seconds);
    }
}
