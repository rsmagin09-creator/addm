<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Не более 10 отправок опросов в минуту с одного IP (по всем опросам) → 429.
        // Автосохранение черновика (функция H) идёт на тот же POST /{code}, но отправкой не считается —
        // у него свой, более мягкий лимит.
        RateLimiter::for('poll-submit', function (Request $request) {
            return $request->boolean('_draft')
                ? Limit::perMinute(120)->by('poll-draft:' . $request->ip())
                : Limit::perMinute(10)->by('poll-submit:' . $request->ip());
        });

        Paginator::defaultView('partials.pagination');
    }
}
