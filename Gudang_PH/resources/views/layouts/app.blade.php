<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul ?? $systemName }}</title>

    {{-- Google Fonts — Inter for a clean, modern feel --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        html, body {
            background: #f1f3f5;
            color: #1e293b;
        }

        body {
            margin: 0;
            min-height: 100vh;
        }

        .app-shell,
        .app-main,
        .app-content,
        .app-content__inner {
            background: #f1f3f5;
        }

        #ai-chat-root[hidden] {
            display: none !important;
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body" style="background:#f1f3f5;color:#1e293b;">

    {{-- ── App Shell: sidebar + main area ── --}}
    <div class="app-shell" style="overflow: visible;">
        @include('partials.sidebar')

        <div class="app-main" style="margin-left: 200px; overflow: visible;">
            @include('partials.topbar')

            <main class="app-content" style="padding: 1.25rem 2rem; overflow: visible;">
                <div class="app-content__inner" style="margin-left: auto; margin-right: auto; max-width: none; padding-bottom: 2rem;">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    @if ($aiChatEnabled && auth()->user()?->hasPermission('ai_chat.use'))
        @include('partials.ai-chat')
    @endif
</body>
</html>
