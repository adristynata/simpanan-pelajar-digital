<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terlalu Banyak Permintaan — {{ config('app.name', 'SimPel Digital') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f8fafc; color: #0f172a; display: flex; min-height: 100vh; align-items: center; justify-content: center; margin: 0; }
        .box { max-width: 420px; padding: 32px; text-align: center; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p { color: #475569; font-size: 14px; line-height: 1.6; margin: 0 0 20px; }
        a { color: #4356E8; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Terlalu banyak permintaan</h1>
        <p>Anda mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu sekitar satu menit lalu coba lagi.</p>
        <a href="{{ url()->previous() }}">Kembali</a>
    </div>
</body>
</html>
