<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @hasSection('meta_refresh')@yield('meta_refresh')@endif
    <title>@yield('title', 'Patent LLM Draft')</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --blue:#7c3aed; --blue-dk:#6d28d9; --blue-lt:#f5f3ff;
            --border:#e2e8f0; --text:#1e293b; --muted:#64748b;
            --error:#dc2626; --warn:#d97706; --ok:#16a34a;
            --bg:#f8fafc; --white:#ffffff; --radius:8px;
        }
        body {
            font-family:'Segoe UI',system-ui,-apple-system,sans-serif;
            background:var(--bg); color:var(--text); min-height:100vh;
        }
        .topbar {
            background:var(--white); border-bottom:1px solid var(--border);
            padding:14px 32px; display:flex; align-items:center; gap:12px;
            position:sticky; top:0; z-index:100; box-shadow:0 1px 4px rgba(0,0,0,.06);
        }
        .topbar-icon {
            width:36px; height:36px; background:var(--blue); border-radius:8px;
            display:flex; align-items:center; justify-content:center;
        }
        .topbar-icon svg { width:20px; height:20px; stroke:white; fill:none; stroke-width:2; stroke-linecap:round; stroke-linejoin:round; }
        .topbar h1 { font-size:1.05rem; font-weight:700; }
        .topbar p  { font-size:.8rem; color:var(--muted); margin-top:1px; }
        .topbar a.crumb { color:var(--muted); font-size:.85rem; text-decoration:none; margin-left:auto; }
        .topbar a.crumb:hover { color:var(--blue); }

        .container { max-width:980px; margin:0 auto; padding:32px 24px; }

        .card {
            background:var(--white); border:1px solid var(--border);
            border-radius:var(--radius); margin-bottom:18px;
        }
        .card-header {
            padding:16px 22px; border-bottom:1px solid var(--border);
            display:flex; align-items:center; justify-content:space-between; gap:12px;
        }
        .card-header h2 { font-size:1rem; font-weight:700; }
        .card-body { padding:22px; }

        .alert {
            border-radius:var(--radius); padding:12px 16px; margin-bottom:18px;
            font-size:.875rem; display:flex; gap:10px; align-items:flex-start;
        }
        .alert-error { background:#fef2f2; border:1px solid #fecaca; color:var(--error); }
        .alert-ok    { background:#f0fdf4; border:1px solid #bbf7d0; color:var(--ok); }
        .alert-info  { background:var(--blue-lt); border:1px solid #ddd6fe; color:var(--blue-dk); }

        label { display:block; font-size:.82rem; font-weight:600; margin-bottom:6px; }
        label .req { color:var(--error); margin-left:2px; }
        textarea, input[type="text"], select {
            width:100%; padding:10px 14px; border:1.5px solid var(--border);
            border-radius:6px; font-size:.9rem; font-family:inherit; line-height:1.6;
            color:var(--text); background:var(--white); resize:vertical;
        }
        select {
            appearance:none; -webkit-appearance:none; -moz-appearance:none;
            padding-right:40px; resize:none; cursor:pointer;
            background-image:url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8' fill='none'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%236b7280' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
            background-repeat:no-repeat; background-position:right 14px center;
        }
        textarea:focus, input:focus, select:focus { outline:none; border-color:var(--blue); box-shadow:0 0 0 3px rgba(124,58,237,.12); }
        .is-invalid { border-color:var(--error) !important; }
        .invalid-feedback { color:var(--error); font-size:.78rem; margin-top:5px; display:block; }
        .form-group { margin-bottom:18px; }

        .btn {
            display:inline-flex; align-items:center; gap:7px;
            border:none; padding:10px 20px; border-radius:6px;
            font-size:.88rem; font-weight:600; cursor:pointer;
            transition:background .15s, transform .1s; text-decoration:none;
        }
        .btn-primary   { background:var(--blue); color:white; }
        .btn-primary:hover { background:var(--blue-dk); }
        .btn-secondary { background:var(--white); color:var(--text); border:1px solid var(--border); }
        .btn-secondary:hover { background:var(--bg); }
        .btn-success   { background:var(--ok); color:white; }
        .btn-success:hover { background:#15803d; }

        .toolbar { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; gap:12px; }

        table { width:100%; border-collapse:collapse; }
        th, td { text-align:left; padding:12px 14px; font-size:.88rem; border-bottom:1px solid var(--border); }
        th { font-weight:600; color:var(--muted); font-size:.78rem; text-transform:uppercase; letter-spacing:.04em; background:var(--bg); }
        tbody tr:last-child td { border-bottom:none; }
        td a { color:var(--blue); text-decoration:none; }
        td a:hover { text-decoration:underline; }

        .badge { display:inline-block; padding:3px 10px; border-radius:999px; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
        .badge-processing { background:#fef3c7; color:#92400e; }
        .badge-resuming   { background:#fef3c7; color:#92400e; }
        .badge-completed  { background:#dcfce7; color:#166534; }
        .badge-failed     { background:#fee2e2; color:#991b1b; }
        .badge-model      { background:var(--blue-lt); color:var(--blue-dk); }

        .empty {
            padding:48px 20px; text-align:center; color:var(--muted); font-size:.9rem;
        }

        .spinner {
            width:36px; height:36px; border:3px solid var(--border); border-top-color:var(--blue);
            border-radius:50%; animation:spin .8s linear infinite; margin:0 auto 16px;
        }
        @keyframes spin { to { transform:rotate(360deg); } }

        .imgs { display:flex; flex-wrap:wrap; gap:12px; margin-top:8px; }
        .imgs img { max-width:240px; border:1px solid var(--border); border-radius:6px; }

        .footer-note { font-size:.75rem; color:var(--muted); margin-top:18px; text-align:right; }

        .prior-art-item {
            border:1px solid var(--border); border-radius:6px; padding:12px 14px;
            margin-bottom:10px; background:var(--bg); font-size:.85rem;
        }
        .prior-art-item .pa-head {
            display:flex; justify-content:space-between; gap:10px; margin-bottom:6px;
            font-weight:600; color:var(--blue-dk);
        }
        .prior-art-item .pa-score { color:var(--muted); font-weight:500; font-size:.78rem; }
        .prior-art-item .pa-abs { color:var(--text); font-size:.82rem; line-height:1.5; }

        .pagination-nav { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:14px; flex-wrap:wrap; }
        .pagination { display:flex; list-style:none; gap:4px; padding:0; margin:0; }
        .pagination .page-link {
            display:inline-flex; align-items:center; justify-content:center;
            min-width:34px; height:34px; padding:0 10px;
            border:1px solid var(--border); border-radius:6px;
            background:var(--white); color:var(--text);
            font-size:.85rem; font-weight:500; text-decoration:none;
            transition:background .12s, border-color .12s, color .12s;
        }
        .pagination .page-link:hover { background:var(--blue-lt); border-color:#ddd6fe; color:var(--blue-dk); }
        .pagination .page-item.active .page-link {
            background:var(--blue); border-color:var(--blue); color:var(--white);
        }
        .pagination .page-item.disabled .page-link {
            background:var(--bg); color:var(--muted); cursor:not-allowed; opacity:.6;
        }
        .pagination .page-item.disabled .page-link:hover { background:var(--bg); border-color:var(--border); color:var(--muted); }
        .pagination-info { font-size:.8rem; color:var(--muted); }
    </style>
</head>
<body>
<div class="topbar">
    <div class="topbar-icon">
        <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
    </div>
    <div>
        <h1>@yield('heading', 'Patent LLM Drafts')</h1>
        <p>@yield('subheading', 'Generate paten via LLM (llama/mistral/qwen) lalu edit & download')</p>
    </div>
    <a href="{{ route('patents-llm.index') }}" class="crumb">← Daftar Draft</a>
    @auth
        <form method="POST" action="{{ route('logout') }}" style="margin-left:12px;">
            @csrf
            <button type="submit" class="btn btn-secondary" style="padding:6px 12px;font-size:.8rem;">Logout ({{ auth()->user()->username }})</button>
        </form>
    @endauth
</div>

<div class="container">
    @if(session('status'))
        <div class="alert alert-ok">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            <div><strong>Masih ada {{ $errors->count() }} field kosong.</strong></div>
        </div>
    @endif

    @yield('content')
</div>
</body>
</html>
