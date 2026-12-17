<!doctype html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | KosKita</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>if (localStorage.getItem('koskita-theme') === 'dark') document.documentElement.dataset.theme = 'dark';</script>
    @vite(['resources/css/app.css'])
</head>
<body class="public-page">
    <main class="login-shell">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">K</span><span>KosKita</span></a>
        <section class="panel login-panel" aria-labelledby="login-title">
            <h1 id="login-title">Masuk ke KosKita</h1><p>Gunakan akun pemilik untuk mengelola data kos.</p>
            @if($errors->any())<div class="flash error" role="alert"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3.5h.01"/></svg><span>{{ $errors->first() }}</span></div>@endif
            <form method="POST" action="{{ route('login.store') }}" class="login-form">
                @csrf
                <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
                <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
                <button class="button primary" type="submit" data-loading-label="Memeriksa...">Masuk</button>
            </form>
        </section>
        <p class="login-footnote">Akun pemilik dibuat melalui perintah pengelola sistem.</p>
    </main>
</body>
</html>
