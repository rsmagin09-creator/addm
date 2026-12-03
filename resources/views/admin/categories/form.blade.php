@extends('layouts.admin')

@section('title', $category->exists ? 'Изменить категорию' : 'Новая категория')
@section('container-class', 'narrow')

@section('content')
    <h1>{{ $category->exists ? 'Изменить категорию' : 'Новая категория' }}</h1>
    <form method="POST" class="card"
          action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif
        <div class="field">
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" value="{{ old('title', $category->title) }}" maxlength="255" required @class(['invalid' => $errors->has('title')])>
            @error('title')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="actions">
            <button class="btn" type="submit">Сохранить</button>
            <a class="btn btn-light" href="{{ route('admin.categories.index') }}">Отмена</a>
        </div>
    </form>
@endsection
