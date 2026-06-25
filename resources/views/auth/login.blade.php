<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Patent Generator</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family:'Segoe UI',system-ui,-apple-system,sans-serif;
            background:#f8fafc; color:#1e293b; min-height:100vh;
            display:flex; align-items:center; justify-content:center; padding:20px;
        }
        .card {
            background:#fff; border:1px solid #e2e8f0; border-radius:8px;
            width:100%; max-width:400px; padding:32px;
            box-shadow:0 4px 12px rgba(0,0,0,.05);
        }
        .brand { display:flex; align-items:center; gap:12px; margin-bottom:24px; }
        .brand-icon {
            width:40px; height:40px; background:#2563eb; border-radius:8px;
            display:flex; align-items:center; justify-content:center;
        }
        .brand-icon svg { width:22px; height:22px; stroke:white; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        h1 { font-size:1.15rem; font-weight:700; }
        p.sub { font-size:.8rem; color:#64748b; margin-top:2px; }
        label { display:block; font-size:.82rem; font-weight:600; margin-bottom:6px; }
        input[type=text], input[type=password] {
            width:100%; padding:10px 14px; border:1.5px solid #e2e8f0;
            border-radius:6px; font-size:.9rem; font-family:inherit;
            color:#1e293b; background:#fff;
        }
        input:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,.12); }
        .form-group { margin-bottom:16px; }
        .btn {
            width:100%; border:none; padding:11px 20px; border-radius:6px;
            font-size:.9rem; font-weight:600; cursor:pointer;
            background:#2563eb; color:white;
        }
        .btn:hover { background:#1d4ed8; }
        .alert-error {
            background:#fef2f2; border:1px solid #fecaca; color:#dc2626;
            padding:10px 14px; border-radius:6px; font-size:.85rem; margin-bottom:16px;
        }
        .invalid-feedback { color:#dc2626; font-size:.78rem; margin-top:5px; display:block; }
    </style>
</head>
<body>
<div class="card">
    <div class="brand">
        <div class="brand-icon">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div>
            <h1>Patent Generator</h1>
            <p class="sub">Silakan login untuk melanjutkan</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert-error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}">
        @csrf
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" autofocus required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn">Login</button>
    </form>
</div>
</body>
</html>
