<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — RekapNilai Guru</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png?v=2') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png?v=2') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&family=Inter:wght@400;500;600&family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0..1,0&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface text-on-surface min-h-screen flex items-center justify-center antialiased">
    <main class="w-full flex items-center justify-center p-4 sm:p-6">
        @yield('content')
    </main>
</body>
</html>
