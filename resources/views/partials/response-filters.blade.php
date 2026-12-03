{{-- Общая форма фильтров для ответов и статистики. Даты — в часовом поясе варианта --}}
<form method="GET" class="card row">
    <div>
        <label for="link_id">Короткая ссылка</label>
        <select id="link_id" name="link_id">
            <option value="">Все</option>
            @foreach ($links as $link)
                <option value="{{ $link->id }}" @selected($filters->linkId === $link->id)>
                    {{ $link->name }} ({{ $link->code }}){{ $link->trashed() ? ' — удалена' : '' }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="date_from">С ({{ App\Support\LocalTime::tz() }})</label>
        <input type="date" id="date_from" name="date_from" value="{{ $filters->dateFrom }}">
        @error('date_from')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div>
        <label for="date_to">По</label>
        <input type="date" id="date_to" name="date_to" value="{{ $filters->dateTo }}">
        @error('date_to')<div class="error">{{ $message }}</div>@enderror
    </div>
    @if ($withSuspicious ?? false)
        <div>
            <label class="check"><input type="checkbox" name="suspicious" value="1" @checked($filters->suspiciousOnly)> Только подозрительные</label>
        </div>
    @endif
    <div class="actions" style="flex:0 0 auto">
        <button class="btn" type="submit">Применить</button>
        <a class="btn btn-light" href="{{ url()->current() }}">Сбросить</a>
    </div>
</form>
