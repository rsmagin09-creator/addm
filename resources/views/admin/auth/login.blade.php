@extends('layouts.admin')

@section('title', 'Вход')
@section('container-class', 'narrow')

@section('content')
    <div class="card" style="max-width:420px;margin:60px auto">
        <h1>Вход в админ-панель</h1>
        <form method="POST" action="{{ route('admin.login') }}">
            @csrf
            <div class="field">
                <label for="login">Логин</label>
                <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus @class(['invalid' => $errors->has('login')])>
                @error('login')
                    <div class="error" id="login-error">{{ $message }}</div>
                @enderror
            </div>
            <div class="field">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required>
                @error('password')<div class="error">{{ $message }}</div>@enderror
            </div>
            <button type="submit" class="btn" id="login-btn">Войти</button>
        </form>
    </div>
@endsection

@if (session('lockout_seconds'))
    @push('scripts')
        <script>
            // Обратный отсчёт до разблокировки (сервер всё равно проверяет сам)
            (function () {
                let left = {{ (int) session('lockout_seconds') }};
                const msg = document.getElementById('login-error');
                const btn = document.getElementById('login-btn');
                btn.disabled = true;
                const timer = setInterval(function () {
                    left--;
                    if (left <= 0) {
                        clearInterval(timer);
                        btn.disabled = false;
                        msg.textContent = 'Можно повторить попытку.';
                        return;
                    }
                    msg.textContent = 'Слишком много неудачных попыток. Повторите через ' + left + ' сек.';
                }, 1000);
            })();
        </script>
    @endpush
@endif
