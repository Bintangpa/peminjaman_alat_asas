<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Sistem Peminjaman Alat</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="auth-brand-icon">PA</div>
            <div>
                <h1 class="auth-title">Sistem Peminjaman Alat</h1>
                <p class="auth-subtitle">Masuk sebagai Admin, Petugas, atau Peminjam (Siswa)</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="username">Username</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    class="form-control"
                    value="{{ old('username') }}"
                    placeholder="Contoh: admin"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 10px 16px;">
                Masuk
            </button>
        </form>
    </div>
</body>
</html>
