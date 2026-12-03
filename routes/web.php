<?php

use App\Http\Controllers\Admin\ApiTokenController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\ResponseController;
use App\Http\Controllers\Admin\ShortLinkController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\PublicPollController;
use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

/*
| Админ-панель. Все страницы — под /admin. Права проверяются политиками через ->can(...):
| аналитик на любом изменяющем маршруте получает 403, гость — редирект на /admin/login.
*/
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('admin.login');
    });

    Route::middleware(['auth', 'staff'])->name('admin.')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/polls')->name('home');

        // Категории (только администратор)
        Route::controller(CategoryController::class)->group(function () {
            Route::get('categories', 'index')->name('categories.index')->can('viewAny', Category::class);
            Route::get('categories/create', 'create')->name('categories.create')->can('create', Category::class);
            Route::post('categories', 'store')->name('categories.store')->can('create', Category::class);
            Route::get('categories/{category}/edit', 'edit')->name('categories.edit')->can('update', 'category');
            Route::put('categories/{category}', 'update')->name('categories.update')->can('update', 'category');
            Route::delete('categories/{category}', 'destroy')->name('categories.destroy')->can('delete', 'category');
        });

        // Опросы
        Route::controller(PollController::class)->group(function () {
            Route::get('polls', 'index')->name('polls.index')->can('viewAny', Poll::class);
            Route::get('polls/trashed', 'trashed')->name('polls.trashed')->can('viewAny', Poll::class);
            Route::get('polls/create', 'create')->name('polls.create')->can('create', Poll::class);
            Route::post('polls', 'store')->name('polls.store')->can('create', Poll::class);
            Route::get('polls/{poll}', 'show')->name('polls.show')->can('view', 'poll');
            Route::get('polls/{poll}/edit', 'edit')->name('polls.edit')->can('update', 'poll');
            Route::put('polls/{poll}', 'update')->name('polls.update')->can('update', 'poll');
            Route::delete('polls/{poll}', 'destroy')->name('polls.destroy')->can('delete', 'poll');
            Route::post('polls/{poll}/copy', 'copy')->name('polls.copy')->can('copy', 'poll');
            Route::post('polls/{poll}/status', 'changeStatus')->name('polls.status')->can('changeStatus', 'poll');
        });

        // Короткие ссылки
        Route::controller(ShortLinkController::class)->scopeBindings()->group(function () {
            Route::get('polls/{poll}/links', 'index')->name('polls.links.index')->can('manageLinks', 'poll');
            Route::post('polls/{poll}/links', 'store')->name('polls.links.store')->can('manageLinks', 'poll');
            Route::patch('polls/{poll}/links/{link}/toggle', 'toggle')->name('polls.links.toggle')->can('manageLinks', 'poll');
            Route::delete('polls/{poll}/links/{link}', 'destroy')->name('polls.links.destroy')->can('manageLinks', 'poll');
        });

        // Ответы, экспорт и статистика — доступны и для удалённых опросов (только просмотр)
        Route::get('polls/{poll}/responses', [ResponseController::class, 'index'])
            ->name('polls.responses.index')->can('view', 'poll')->withTrashed();
        Route::get('polls/{poll}/responses/export', [ResponseController::class, 'export'])
            ->name('polls.responses.export')->can('view', 'poll')->withTrashed();
        Route::patch('polls/{poll}/responses/{response}/exclude', [ResponseController::class, 'toggleExcluded'])
            ->name('polls.responses.exclude')->can('exclude', 'response')->scopeBindings();
        Route::get('polls/{poll}/stats', [StatsController::class, 'show'])
            ->name('polls.stats')->can('view', 'poll')->withTrashed();

        // API-токены (только администратор)
        Route::get('tokens', [ApiTokenController::class, 'index'])->name('tokens.index')->can('viewAny', ApiToken::class);
        Route::post('tokens', [ApiTokenController::class, 'store'])->name('tokens.store')->can('create', ApiToken::class);
        Route::delete('tokens/{token}', [ApiTokenController::class, 'destroy'])->name('tokens.destroy')->can('revoke', 'token');

        // Журнал действий
        Route::get('audit', [AuditController::class, 'index'])->name('audit.index')->can('viewAny', AuditLog::class);
    });
});

/*
| Прохождение опроса по короткой ссылке http://<домен>/<код>.
| Объявлено последним, чтобы не перехватывать /admin.
*/
Route::middleware('poll.link')->where(['code' => '[A-Za-z0-9_-]{1,64}'])->group(function () {
    Route::get('/{code}', [PublicPollController::class, 'show'])->name('poll.show');
    Route::post('/{code}', [PublicPollController::class, 'submit'])->name('poll.submit')->middleware('throttle:poll-submit');
});
