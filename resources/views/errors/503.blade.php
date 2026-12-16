<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layanan Sedang Tidak Tersedia — {{ config('app.name', 'KuproyCut') }}</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f6f8f7;
            color: #1e293b;
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            padding: 1.5rem;
        }
        .card {
            max-width: 26rem;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .badge {
            display: inline-block;
            background: #eef7f2;
            color: #14452f;
            font-weight: 700;
            font-size: 0.75rem;
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            margin-bottom: 1rem;
        }
        h1 { font-size: 1.25rem; margin: 0 0 0.5rem; color: #0f172a; }
        p { font-size: 0.875rem; line-height: 1.6; color: #64748b; margin: 0 0 1.25rem; }
        a {
            display: inline-block;
            background: #14452f;
            color: #ffffff;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.65rem 1.25rem;
            border-radius: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">503 &bull; Gangguan Koneksi Sementara</span>
        <h1>Layanan Sedang Tidak Tersedia</h1>
        <p>{{ $message ?? 'Sistem sedang tidak dapat terhubung ke database. Silakan muat ulang halaman dalam beberapa saat.' }}</p>
        <a href="/">Coba Muat Ulang</a>
    </div>
</body>
</html>
