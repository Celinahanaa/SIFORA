<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sifora') — Sifora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&family=Fraunces:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/sifora.css') }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    @stack('styles')
</head>
<body class="bg-white">
<div class="d-flex">

    <!-- Sidebar: offcanvas di mobile, tetap di desktop -->
    <aside class="sidebar offcanvas-md offcanvas-start d-flex flex-column" tabindex="-1" id="sidebar" aria-label="Menu utama">
        <div class="px-4 pt-4 pb-3 d-flex align-items-center justify-content-between">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                <img src="{{ asset('images/logo.svg') }}" alt="Logo SIFORA" width="35" height="35">
                <span class="brand-name">SIFORA</span>
            </a>
            <button type="button" class="btn-close d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>

        <nav class="nav nav-pills flex-column flex-grow-1 px-3 gap-1 overflow-auto">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i data-lucide="layout-dashboard" width="18" height="18"></i> Dashboard
            </a>
            <a href="{{ route('barang.index') }}" class="nav-link {{ request()->routeIs('barang.*') ? 'active' : '' }}">
                <i data-lucide="package" width="18" height="18"></i> Data Barang
            </a>
            <a href="{{ route('transaksi.index') }}" class="nav-link {{ request()->routeIs('transaksi.*') ? 'active' : '' }}">
                <i data-lucide="repeat" width="18" height="18"></i> Transaksi
            </a>
            <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <i data-lucide="clipboard-list" width="18" height="18"></i> Laporan
            </a>
            <a href="{{ route('kadaluarsa.index') }}" class="nav-link {{ request()->routeIs('kadaluarsa.*') ? 'active' : '' }}">
                <i data-lucide="package-x" width="18" height="18"></i> Kadaluarsa
            </a>
            <a href="{{ route('master.index') }}" class="nav-link {{ request()->routeIs('master.*') ? 'active' : '' }}">
                <i data-lucide="database" width="18" height="18"></i> Master Data
            </a>
            <a href="{{ route('log.index') }}" class="nav-link {{ request()->routeIs('log.*') ? 'active' : '' }}">
                <i data-lucide="history" width="18" height="18"></i> Log Aktivitas
            </a>
            <hr class="my-2 text-secondary-emphasis opacity-25">
            <a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                <i data-lucide="shopping-cart" width="18" height="18"></i> Kasir (POS)
            </a>
        </nav>

        <div class="p-3 border-top">
            <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-body-tertiary">
                <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
                <strong class="small text-truncate flex-grow-1">{{ auth()->user()->name }}</strong>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-link text-secondary p-1" title="Logout">
                        <i data-lucide="log-out" width="16" height="16"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main -->
    <div class="flex-grow-1 min-vh-100 d-flex flex-column" style="min-width:0">
        <header class="topbar sticky-top bg-white border-bottom d-flex align-items-center gap-3 px-3 px-md-4">
            <button class="btn btn-light d-md-none p-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Menu">
                <i data-lucide="menu" width="22" height="22"></i>
            </button>
            <div class="fw-bold fs-6">@yield('page-title', 'Dashboard')</div>
            <span class="topbar-date ms-auto d-none d-sm-inline badge rounded-pill text-bg-light fw-normal text-secondary" id="currentDate"></span>
        </header>

        <main class="flex-grow-1 p-3 p-md-4">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error') || $errors->has('error'))
                <div class="alert alert-danger">{{ session('error') ?? $errors->first('error') }}</div>
            @endif
            @if($errors->any() && !$errors->has('error'))
                <div class="alert alert-danger">Terdapat kesalahan input. Harap periksa form kembali.</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    lucide.createIcons();
    document.getElementById('currentDate').textContent = new Date().toLocaleDateString('id-ID', {
        weekday: 'short', day: 'numeric', month: 'long', year: 'numeric'
    });
</script>
@stack('scripts')
</body>
</html>
