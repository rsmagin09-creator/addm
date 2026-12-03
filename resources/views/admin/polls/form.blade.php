@extends('layouts.admin')

@php
    use App\Enums\QuestionType;
    use App\Services\PollEditGuard;
    use App\Support\LocalTime;
    $isEdit = $poll->exists;
@endphp

@section('title', $isEdit ? 'Изменить опрос' : 'Новый опрос')

@section('content')
    <h1>{{ $isEdit ? 'Изменить опрос' : 'Новый опрос' }}</h1>

    @if ($mode === PollEditGuard::STRUCTURE)
        <div class="locked-note">Опрос опубликован или закрыт: можно менять тексты, категорию, период и порядок вопросов. Добавлять и удалять вопросы и варианты, менять тип и параметры нельзя.</div>
    @elseif ($mode === PollEditGuard::TEXTS)
        <div class="locked-note">В опросе есть ответы: можно менять только заголовок, описание, период и тексты вопросов и вариантов. В уже сохранённых ответах останутся старые тексты.</div>
    @endif

    @if ($errors->any())
        <div class="flash flash-error">Проверьте форму: есть ошибки ({{ $errors->count() }}).</div>
    @endif

    <form method="POST" id="poll-form" action="{{ $isEdit ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card">
            <div class="field">
                <label for="title">Заголовок</label>
                <input type="text" id="title" name="title" maxlength="255" value="{{ old('title', $poll->title) }}" @class(['invalid' => $errors->has('title')])>
                @error('title')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="description">Описание</label>
                <textarea id="description" name="description" maxlength="2000" @class(['invalid' => $errors->has('description')])>{{ old('description', $poll->description) }}</textarea>
                @error('description')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="row">
                <div class="field">
                    <label for="category_id">Категория</label>
                    @if ($mode === PollEditGuard::TEXTS)
                        <input type="hidden" name="category_id" value="{{ $poll->category_id }}">
                        <select id="category_id" disabled>
                    @else
                        <select id="category_id" name="category_id" @class(['invalid' => $errors->has('category_id')])>
                    @endif
                        <option value="">— выберите —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $poll->category_id) == $category->id)>{{ $category->title }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="starts_at">Начало ({{ LocalTime::tz() }})</label>
                    <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', LocalTime::toInput($poll->starts_at)) }}" @class(['invalid' => $errors->has('starts_at')])>
                    @error('starts_at')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label for="ends_at">Окончание ({{ LocalTime::tz() }})</label>
                    <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', LocalTime::toInput($poll->ends_at)) }}" @class(['invalid' => $errors->has('ends_at')])>
                    @error('ends_at')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>

        <h2>Вопросы</h2>
        @error('questions')<div class="flash flash-error">{{ $message }}</div>@enderror
        <div id="questions"></div>

        @if ($mode === PollEditGuard::FULL)
            <button type="button" class="btn btn-light" id="add-question">+ Добавить вопрос</button>
        @endif

        <div class="actions" style="margin-top:24px">
            <button type="submit" class="btn">Сохранить</button>
            <a class="btn btn-light" href="{{ $isEdit ? route('admin.polls.show', $poll) : route('admin.polls.index') }}">Отмена</a>
        </div>
    </form>

      @php
        $editorData = [
            'mode' => $mode,
            'types' => QuestionType::labels(),
            'questions' => array_values(is_array($questions) ? $questions : []),
            'errors' => $errors->getMessages(),
        ];
    @endphp
    <script type="application/json" id="poll-editor-data">@json($editorData)</script>