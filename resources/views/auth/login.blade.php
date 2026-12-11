<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sifora</title>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/sifora.css') }}" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-white">

<div class="row g-0 min-vh-100">
    <!-- Kiri: form -->
    <div class="col-lg-5 d-flex flex-column justify-content-center p-4 p-md-5">
        <div class="d-flex align-items-center gap-2 mb-4 mb-md-5">
            <img src="{{ asset('images/logo.svg') }}" alt="Logo SIFORA" width="65" height="65">
            <span class="brand-name" style="font-size:2.25rem">SIFORA</span>
        </div>

        <div class="mb-4">
            <h1 class="h4 fw-bolder mb-2">Selamat Datang!</h1>
            <p class="text-secondary mb-0">Masuk dan pantau inventori tokomu</p>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Alamat Email</label>
                <div class="input-group @error('email') has-validation @enderror">
                    <span class="input-group-text bg-white text-secondary"><i data-lucide="mail" width="16" height="16"></i></span>
                    <input type="email" id="email" name="email" class="form-control py-2 @error('email') is-invalid @enderror"
                        placeholder="email@gmail.com" value="{{ old('email') }}" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white text-secondary"><i data-lucide="lock" width="16" height="16"></i></span>
                    <input type="password" id="password" name="password" class="form-control py-2" placeholder="••••••••" required>
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label text-secondary" for="remember">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                Masuk ke Sistem <i data-lucide="arrow-right" width="16" height="16"></i>
            </button>
        </form>

        <p class="text-center text-secondary small mt-4 mb-0">
            Butuh akun baru? <a href="https://wa.me/62895371405852" class="fw-semibold text-decoration-none">Hubungi pengurus sistem</a>
        </p>
    </div>

    <!-- Kanan: promo -->
    <div class="col-lg-7 d-none d-lg-flex flex-column login-promo p-5">
        <div id="promo" class="carousel slide carousel-fade position-relative" data-bs-ride="carousel" data-bs-interval="4000" style="max-width:500px; min-height:250px; z-index:1">
            <div class="carousel-inner">
                <div class="carousel-item active">
                    <h2 class="text-white fw-bolder fs-3">Kelola stok toko</h2>
                    <p class="text-white-50 fs-6">Pantau barang, catat transaksi, dan lihat estimasi laba dari satu dashboard yang simpel.</p>
                </div>
                <div class="carousel-item">
                    <h2 class="text-white fw-bolder fs-3">Gak perlu lagi catat manual</h2>
                    <p class="text-white-50 fs-6">Semua transaksi masuk dan keluar otomatis tercatat rapi, kapan saja bisa dicek.</p>
                </div>
                <div class="carousel-item">
                    <h2 class="text-white fw-bolder fs-3">Tahu untung rugi setiap saat</h2>
                    <p class="text-white-50 fs-6">Estimasi laba dan nilai stok langsung terhitung, gak perlu hitung manual lagi.</p>
                </div>
            </div>
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#promo" data-bs-slide-to="0" class="active" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#promo" data-bs-slide-to="1" aria-label="Slide 2"></button>
                <button type="button" data-bs-target="#promo" data-bs-slide-to="2" aria-label="Slide 3"></button>
            </div>
        </div>

        <!-- Mock dashboard -->
        <div class="card border-0 rounded-4 mock-card mt-auto position-relative" style="z-index:1">
            <div class="card-body p-4">
                <div class="mb-3"><strong style="font-family:'Fraunces',serif">SIFORA</strong></div>
                <div class="row g-2 mb-3">
                    <div class="col"><div class="bg-body-tertiary rounded-3 p-2 px-3">
                        <small class="d-block text-secondary text-uppercase" style="font-size:.6rem">Total Barang</small><strong>128</strong>
                    </div></div>
                    <div class="col"><div class="bg-body-tertiary rounded-3 p-2 px-3">
                        <small class="d-block text-secondary text-uppercase" style="font-size:.6rem">Transaksi Hari Ini</small><strong class="text-success">↑ 24</strong>
                    </div></div>
                    <div class="col"><div class="bg-body-tertiary rounded-3 p-2 px-3">
                        <small class="d-block text-secondary text-uppercase" style="font-size:.6rem">Stok Rendah</small><strong class="text-primary">3</strong>
                    </div></div>
                </div>
                <div class="mock-bars">
                    <div style="height:35%"></div><div style="height:55%"></div><div style="height:40%"></div>
                    <div class="tall" style="height:85%"></div><div style="height:60%"></div><div style="height:45%"></div><div style="height:70%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
