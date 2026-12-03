@extends('layouts.admin')

@section('title', 'Категории')

@section('content')
    <div class="actions" style="justify-content:space-between;margin-bottom:16px">
        <h1 style="margin:0">Категории</h1>
        <a class="btn" href="{{ route('admin.categories.create') }}">+ Новая категория</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Заголовок</th><th>Опросов</th><th></th></tr></thead>
            <tbody>
            @forelse ($categories as $category)
                <tr>
                    <td>{{ $category->title }}</td>
                    <td>{{ $category->polls_count }}</td>
                    <td class="actions">
                        <a class="btn btn-light btn-sm" href="{{ route('admin.categories.edit', $category) }}">Изменить</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">Удалить</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">Категорий пока нет.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
