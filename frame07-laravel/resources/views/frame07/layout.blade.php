<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'FRAME.07 // Y2K Photobooth')</title>
    <link rel="stylesheet" href="{{ asset('css/y2k-chrome.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="brand">
            <span class="brand-badge">Y2K // 07</span>
            <a href="{{ route('home') }}" class="brand-title">FRAME.07</a>
        </div>
        <nav class="nav-links">
            <a href="{{ route('home') }}">Booking</a>
            <a href="{{ route('eticket.show') }}">E-Ticket</a>
            <a href="{{ route('gallery') }}">Galeri</a>
            <a href="{{ route('admin.index') }}">Admin</a>
        </nav>
    </header>

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>