<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Админ-панель') — Admin Polls</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    <header class="topbar">
        <div class="inner">
            <a class="brand" href="{{ route('admin.polls.index') }}">Admin Polls</a>
            <a href="{{ route('admin.polls.index') }}" @class(['active' => request()->routeIs('admin.polls.index', 'admin.polls.show', 'admin.polls.create', 'admin.polls.edit')])>Опросы</a>
            <a href="{{ route('admin.polls.trashed') }}" @class(['active' => request()->routeIs('admin.polls.trashed')])>Удалённые</a>
            @can('viewAny', App\Models\Category::class)
                <a href="{{ route('admin.categories.index') }}" @class(['active' => request()->routeIs('admin.categories.*')])>Категории</a>
            @endcan
            @can('viewAny', App\Models\ApiToken::class)
                <a href="{{ route('admin.tokens.index') }}" @class(['active' => request()->routeIs('admin.tokens.*')])>API-токены</a>
            @endcan
            <a href="{{ route('admin.audit.index') }}" @class(['active' => request()->routeIs('admin.audit.*')])>Журнал</a>
            <span class="spacer"></span>
            <span class="small">{{ auth()->user()->name }} ({{ auth()->user()->role->label() }})</span>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn-link">Выйти</button>
            </form>
        </div>
    </header>
@endauth

<main class="container @yield('container-class')">
    @include('partials.flash')
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
