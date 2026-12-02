<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Peminjaman Alat</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
@php
    $currentUser = auth()->user();
    $isAdmin = $currentUser->isAdmin();
    $isPetugas = $currentUser->isPetugas();
    $isPeminjam = $currentUser->isPeminjam();

    $homeUrl = match ($currentUser->role) {
        'admin' => route('admin.dashboard'),
        'petugas' => route('petugas.dashboard'),
        default => route('peminjam.dashboard'),
    };
    $homeActive = match ($currentUser->role) {
        'admin' => request()->routeIs('admin.dashboard'),
        'petugas' => request()->routeIs('petugas.dashboard'),
        default => request()->routeIs('peminjam.dashboard'),
    };
    $panelTitle = match ($currentUser->role) {
        'admin' => 'Administrator',
        'petugas' => 'Petugas',
        default => 'Peminjam (Siswa)',
    };
@endphp
<div class="app-shell">
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">PA</div>
            <div>
                <div class="sidebar-brand">Peminjaman Alat</div>
                <div class="sidebar-role">Panel {{ $panelTitle }}</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section-label">Utama</div>
            <a href="{{ $homeUrl }}" class="nav-link {{ $homeActive ? 'active' : '' }}">
                <x-icon name="layout-dashboard" />
                <span>Dashboard</span>
            </a>

            @if ($isPeminjam)
                <div class="nav-section-label">Peminjaman Saya</div>
                <a href="{{ route('peminjam.katalog.index') }}" class="nav-link {{ request()->routeIs('peminjam.katalog.*') ? 'active' : '' }}">
                    <x-icon name="wrench" />
                    <span>Katalog &amp; Pinjam Alat</span>
                </a>
                <a href="{{ route('peminjam.peminjaman.index') }}" class="nav-link {{ request()->routeIs('peminjam.peminjaman.*') ? 'active' : '' }}">
                    <x-icon name="clipboard-list" />
                    <span>Riwayat Peminjaman</span>
                </a>
            @else
                <div class="nav-section-label">Master Data</div>
                @if ($isAdmin)
                    <a href="{{ route('admin.alat.index') }}" class="nav-link {{ request()->routeIs('admin.alat.*') ? 'active' : '' }}">
                        <x-icon name="wrench" />
                        <span>Data Alat (Model)</span>
                    </a>
                @endif
                <a href="{{ route('admin.unit.index') }}" class="nav-link {{ request()->routeIs('admin.unit.*') ? 'active' : '' }}">
                    <x-icon name="qr-code" />
                    <span>Unit &amp; Label QR</span>
                </a>
                @if ($isAdmin)
                    <a href="{{ route('admin.kategori.index') }}" class="nav-link {{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">
                        <x-icon name="grid" />
                        <span>Kategori Alat</span>
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <x-icon name="users" />
                        <span>Pengguna</span>
                    </a>
                @endif

                <div class="nav-section-label">Operasional</div>
                <a href="{{ route('admin.peminjaman.index') }}" class="nav-link {{ request()->routeIs('admin.peminjaman.*') ? 'active' : '' }}">
                    <x-icon name="clipboard-list" />
                    <span>Peminjaman &amp; Denda</span>
                </a>
                <a href="{{ route('admin.opname.index') }}" class="nav-link {{ request()->routeIs('admin.opname.*') ? 'active' : '' }}">
                    <x-icon name="scan-line" />
                    <span>Stock Opname</span>
                </a>
                @if ($isAdmin)
                    <a href="{{ route('admin.laporan.index') }}" class="nav-link {{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
                        <x-icon name="bar-chart" />
                        <span>Laporan</span>
                    </a>
                    <a href="{{ route('admin.logs.index') }}" class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}">
                        <x-icon name="history" />
                        <span>Log Aktivitas</span>
                    </a>
                    <a href="{{ route('admin.backup.index') }}" class="nav-link {{ request()->routeIs('admin.backup.*') ? 'active' : '' }}">
                        <x-icon name="database" />
                        <span>Backup &amp; Restore SQL</span>
                    </a>
                @endif
            @endif
        </nav>

        <div class="sidebar-footer">
            <div class="user-chip">
                <div>
                    <div class="user-chip-name">{{ auth()->user()->nama_lengkap }}</div>
                    <div class="user-chip-sub">{{ '@' . auth()->user()->username }} · {{ strtoupper(auth()->user()->role) }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-ghost" title="Keluar">
                        <x-icon name="log-out" size="15" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="document.getElementById('adminSidebar').classList.toggle('open')" aria-label="Menu">
                    <x-icon name="menu" size="18" />
                </button>
                <h1 class="topbar-title">@yield('page_title', 'Dashboard')</h1>
            </div>
            <div class="topbar-right">
                <span class="badge badge-primary">db_peminjaman_alat</span>
                <span class="text-muted">{{ now()->format('d M Y') }}</span>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Terdapat kesalahan input:</strong>
                    <ul style="margin: 6px 0 0 18px; padding: 0;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
