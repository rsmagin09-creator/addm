@if (session('success'))
    <div class="flash flash-success">
        {{ session('success') }}
        @if (session('created_link'))
            <code>{{ session('created_link') }}</code>
        @endif
        @if (session('plain_token'))
            <div style="margin-top:6px"><code>{{ session('plain_token') }}</code></div>
        @endif
    </div>
@endif
@if (session('error'))
    <div class="flash flash-error">{{ session('error') }}</div>
@endif
