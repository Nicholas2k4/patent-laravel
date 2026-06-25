<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Generator Deskripsi Paten</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --blue:    #2563eb;
            --blue-dk: #1d4ed8;
            --blue-lt: #eff6ff;
            --border:  #e2e8f0;
            --text:    #1e293b;
            --muted:   #64748b;
            --error:   #dc2626;
            --warn:    #d97706;
            --bg:      #f8fafc;
            --white:   #ffffff;
            --radius:  8px;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            padding: 0;
        }

        /* ── Top bar ── */
        .topbar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 14px 32px;
            display: flex;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .topbar-icon {
            width: 36px; height: 36px;
            background: var(--blue);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
        }
        .topbar-icon svg { width: 20px; height: 20px; stroke: white; fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .topbar h1 { font-size: 1.05rem; font-weight: 700; color: var(--text); }
        .topbar p  { font-size: .8rem; color: var(--muted); margin-top: 1px; }

        /* ── Layout ── */
        .layout {
            display: grid;
            grid-template-columns: 220px 1fr;
            min-height: calc(100vh - 65px);
        }

        /* ── Sidebar nav ── */
        .sidebar {
            background: var(--white);
            border-right: 1px solid var(--border);
            padding: 24px 0;
            position: sticky;
            top: 65px;
            height: calc(100vh - 65px);
            overflow-y: auto;
        }
        .sidebar-title {
            font-size: .68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            padding: 0 20px 10px;
        }
        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 20px;
            font-size: .83rem;
            color: var(--muted);
            cursor: pointer;
            border-left: 3px solid transparent;
            transition: all .15s;
            text-decoration: none;
        }
        .nav-item:hover { background: var(--bg); color: var(--text); }
        .nav-item.active { background: var(--blue-lt); color: var(--blue); border-left-color: var(--blue); font-weight: 600; }
        .nav-item .num {
            width: 20px; height: 20px;
            border-radius: 50%;
            background: var(--border);
            color: var(--muted);
            font-size: .7rem;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .nav-item.active .num { background: var(--blue); color: white; }
        .nav-item.done .num { background: #16a34a; color: white; }

        /* ── Main content ── */
        .main {
            padding: 32px 40px;
            max-width: 860px;
        }

        /* ── Alert ── */
        .alert {
            border-radius: var(--radius);
            padding: 14px 18px;
            margin-bottom: 24px;
            font-size: .875rem;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: var(--error); }
        .alert svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 1px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

        /* ── Section cards ── */
        .section {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            margin-bottom: 24px;
            scroll-margin-top: 80px;
        }
        .section-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .section-badge {
            width: 28px; height: 28px;
            border-radius: 50%;
            background: var(--blue-lt);
            color: var(--blue);
            font-size: .75rem;
            font-weight: 700;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
        }
        .section-header h2 { font-size: .95rem; font-weight: 700; color: var(--text); }
        .section-header p  { font-size: .78rem; color: var(--muted); margin-top: 2px; }
        .section-body { padding: 24px; }

        /* ── Form fields ── */
        .form-group { margin-bottom: 0; }
        label {
            display: block;
            font-size: .82rem;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 6px;
        }
        label .req { color: var(--error); margin-left: 2px; }
        label .hint { font-weight: 400; color: var(--muted); margin-left: 6px; }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            font-size: .9rem;
            font-family: inherit;
            line-height: 1.6;
            color: var(--text);
            background: var(--white);
            resize: vertical;
            transition: border-color .15s, box-shadow .15s;
        }
        input[type="text"]:focus,
        textarea:focus {
            outline: none;
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }
        .is-invalid { border-color: var(--error) !important; }
        .invalid-feedback { color: var(--error); font-size: .78rem; margin-top: 5px; }

        .field-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 5px;
            min-height: 18px;
        }
        .char-count { font-size: .75rem; color: var(--muted); }
        .char-count.warn { color: var(--warn); }
        .char-count.over { color: var(--error); }
        .word-count { font-size: .75rem; color: var(--muted); }

        /* ── Submit bar ── */
        .submit-bar {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .submit-info { font-size: .82rem; color: var(--muted); }
        .submit-info strong { color: var(--text); }

        .btn-generate {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--blue);
            color: white;
            border: none;
            padding: 11px 28px;
            border-radius: 6px;
            font-size: .9rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s, transform .1s;
            white-space: nowrap;
        }
        .btn-generate:hover:not(:disabled) { background: var(--blue-dk); transform: translateY(-1px); }
        .btn-generate:active:not(:disabled) { transform: translateY(0); }
        .btn-generate:disabled { background: #93c5fd; cursor: not-allowed; transform: none; }
        .btn-generate svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }

        @keyframes spin { to { transform: rotate(360deg); } }
        .spinning { animation: spin .8s linear infinite; }

        /* ── Progress ring on nav ── */
        @media (max-width: 700px) {
            .layout { grid-template-columns: 1fr; }
            .sidebar { display: none; }
            .main { padding: 24px 20px; }
        }
    </style>
</head>
<body>

{{-- ── Top bar ── --}}
<div class="topbar">
    <div class="topbar-icon">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
    </div>
    <div>
        <h1>Generator Deskripsi Paten</h1>
        <p>Isi 8 bidang di bawah → klik Generate → unduh file .docx siap pakai</p>
    </div>
</div>

<div class="layout">

    {{-- ── Sidebar ── --}}
    <nav class="sidebar">
        <div class="sidebar-title">Navigasi Seksi</div>
        <a href="#sec-judul"    class="nav-item active" data-sec="sec-judul">    <span class="num">1</span> Judul Invensi</a>
        <a href="#sec-bidang"   class="nav-item"        data-sec="sec-bidang">   <span class="num">2</span> Bidang Teknik</a>
        <a href="#sec-latar"    class="nav-item"        data-sec="sec-latar">    <span class="num">3</span> Latar Belakang</a>
        <a href="#sec-uraian-s" class="nav-item"        data-sec="sec-uraian-s"> <span class="num">4</span> Uraian Singkat</a>
        <a href="#sec-gambar"   class="nav-item"        data-sec="sec-gambar">   <span class="num">5</span> Uraian Gambar</a>
        <a href="#sec-uraian-l" class="nav-item"        data-sec="sec-uraian-l"> <span class="num">6</span> Uraian Lengkap</a>
        <a href="#sec-klaim"    class="nav-item"        data-sec="sec-klaim">    <span class="num">7</span> Klaim</a>
        <a href="#sec-abstrak"  class="nav-item"        data-sec="sec-abstrak">  <span class="num">8</span> Abstrak</a>
        <a href="#sec-images"   class="nav-item"        data-sec="sec-images">   <span class="num">9</span> Gambar (Opsional)</a>
    </nav>

    {{-- ── Main ── --}}
    <main class="main">

        @if($errors->any())
        <div class="alert alert-error">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div>
                <strong>Ada {{ $errors->count() }} kesalahan.</strong> Periksa kembali isian di bawah.
            </div>
        </div>
        @endif

        <form method="POST" action="{{ route('patent.generate') }}" id="patentForm" enctype="multipart/form-data" novalidate>
        @csrf

        {{-- 1. Judul --}}
        <div class="section" id="sec-judul">
            <div class="section-header">
                <div class="section-badge">1</div>
                <div>
                    <h2>Judul Invensi</h2>
                    <p>Nama invensi, ditulis singkat dan jelas (huruf kapital disarankan)</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="judul_invensi">Judul Invensi <span class="req">*</span></label>
                    <input
                        type="text"
                        id="judul_invensi"
                        name="judul_invensi"
                        value="{{ old('judul_invensi') }}"
                        maxlength="500"
                        placeholder="Contoh: ALAT PEMURNIAN AIR BERBASIS MEMBRAN NANO"
                        class="{{ $errors->has('judul_invensi') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-judul', 500)"
                        onblur="markDone('sec-judul', this)"
                    >
                    <div class="field-footer">
                        @error('judul_invensi')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-judul">0 / 500</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Bidang Teknik --}}
        <div class="section" id="sec-bidang">
            <div class="section-header">
                <div class="section-badge">2</div>
                <div>
                    <h2>Bidang Teknik Invensi</h2>
                    <p>Jelaskan bidang teknik yang berkaitan dengan invensi</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="bidang_teknik_invensi">Isi Bidang Teknik <span class="req">*</span></label>
                    <textarea
                        id="bidang_teknik_invensi"
                        name="bidang_teknik_invensi"
                        rows="5"
                        maxlength="5000"
                        placeholder="Invensi ini mengenai [bidang umum]... lebih khusus lagi, invensi ini berhubungan dengan [detail bidang]..."
                        class="{{ $errors->has('bidang_teknik_invensi') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-bidang', 5000)"
                        onblur="markDone('sec-bidang', this)"
                    >{{ old('bidang_teknik_invensi') }}</textarea>
                    <div class="field-footer">
                        @error('bidang_teknik_invensi')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-bidang">0 / 5000</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Latar Belakang --}}
        <div class="section" id="sec-latar">
            <div class="section-header">
                <div class="section-badge">3</div>
                <div>
                    <h2>Latar Belakang Masalah</h2>
                    <p>Uraikan masalah yang ada dan invensi terdahulu beserta kekurangannya</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="latar_belakang_masalah">Isi Latar Belakang <span class="req">*</span><span class="hint">— gunakan Enter untuk paragraf baru</span></label>
                    <textarea
                        id="latar_belakang_masalah"
                        name="latar_belakang_masalah"
                        rows="8"
                        maxlength="10000"
                        placeholder="Invensi ini telah dikenal dan digunakan untuk...&#10;&#10;Invensi teknologi yang berkaitan dengan... juga telah diungkapkan pada paten...&#10;&#10;Namun demikian invensi tersebut masih mempunyai kelemahan..."
                        class="{{ $errors->has('latar_belakang_masalah') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-latar', 10000)"
                        onblur="markDone('sec-latar', this)"
                    >{{ old('latar_belakang_masalah') }}</textarea>
                    <div class="field-footer">
                        @error('latar_belakang_masalah')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-latar">0 / 10000</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Uraian Singkat Invensi --}}
        <div class="section" id="sec-uraian-s">
            <div class="section-header">
                <div class="section-badge">4</div>
                <div>
                    <h2>Uraian Singkat Invensi</h2>
                    <p>Tujuan dan ringkasan cara kerja invensi</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="uraian_singkat_invensi">Isi Uraian Singkat <span class="req">*</span></label>
                    <textarea
                        id="uraian_singkat_invensi"
                        name="uraian_singkat_invensi"
                        rows="6"
                        maxlength="10000"
                        placeholder="Tujuan utama dari invensi ini adalah untuk mengatasi permasalahan... dimana suatu [Judul Invensi] sesuai dengan invensi ini terdiri dari..."
                        class="{{ $errors->has('uraian_singkat_invensi') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-uraian-s', 10000)"
                        onblur="markDone('sec-uraian-s', this)"
                    >{{ old('uraian_singkat_invensi') }}</textarea>
                    <div class="field-footer">
                        @error('uraian_singkat_invensi')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-uraian-s">0 / 10000</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Uraian Singkat Gambar --}}
        <div class="section" id="sec-gambar">
            <div class="section-header">
                <div class="section-badge">5</div>
                <div>
                    <h2>Uraian Singkat Gambar</h2>
                    <p>Deskripsi singkat tiap gambar/figur yang menyertai dokumen</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="uraian_singkat_gambar">Isi Uraian Gambar <span class="req">*</span><span class="hint">— satu gambar per baris</span></label>
                    <textarea
                        id="uraian_singkat_gambar"
                        name="uraian_singkat_gambar"
                        rows="5"
                        maxlength="5000"
                        placeholder="Gambar 1, adalah gambar pandangan perspektif dari [Judul Invensi] sesuai dengan invensi ini.&#10;Gambar 2, adalah blok diagram...&#10;Gambar 3, adalah diagram alir (flowchart)..."
                        class="{{ $errors->has('uraian_singkat_gambar') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-gambar', 5000)"
                        onblur="markDone('sec-gambar', this)"
                    >{{ old('uraian_singkat_gambar') }}</textarea>
                    <div class="field-footer">
                        @error('uraian_singkat_gambar')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-gambar">0 / 5000</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. Uraian Lengkap --}}
        <div class="section" id="sec-uraian-l">
            <div class="section-header">
                <div class="section-badge">6</div>
                <div>
                    <h2>Uraian Lengkap Invensi</h2>
                    <p>Penjelasan detail invensi mengacu pada gambar-gambar</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="uraian_lengkap_invensi">Isi Uraian Lengkap <span class="req">*</span></label>
                    <textarea
                        id="uraian_lengkap_invensi"
                        name="uraian_lengkap_invensi"
                        rows="10"
                        maxlength="20000"
                        placeholder="Invensi ini akan secara lengkap diuraikan dengan mengacu kepada gambar-gambar yang menyertainya.&#10;&#10;Mengacu pada Gambar 1, yang memperlihatkan gambar detail secara lengkap [Judul Invensi], yang terdiri dari..."
                        class="{{ $errors->has('uraian_lengkap_invensi') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-uraian-l', 20000)"
                        onblur="markDone('sec-uraian-l', this)"
                    >{{ old('uraian_lengkap_invensi') }}</textarea>
                    <div class="field-footer">
                        @error('uraian_lengkap_invensi')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-uraian-l">0 / 20000</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 7. Klaim --}}
        <div class="section" id="sec-klaim">
            <div class="section-header">
                <div class="section-badge">7</div>
                <div>
                    <h2>Klaim</h2>
                    <p>Mulai setiap klaim pada baris baru: "1. &nbsp;Suatu…", "2. &nbsp;…sesuai klaim 1, dimana…"</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="klaim">Isi Klaim <span class="req">*</span></label>
                    <textarea
                        id="klaim"
                        name="klaim"
                        rows="9"
                        maxlength="10000"
                        placeholder="1.  Suatu [Judul Invensi] yang terdiri dari (1)..., (2)..., yang dicirikan dengan...&#10;&#10;2.  [Judul Invensi] sesuai dengan klaim 1, dimana...&#10;&#10;3.  [Judul Invensi] sesuai dengan klaim 1 atau 2, dimana..."
                        class="{{ $errors->has('klaim') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-klaim', 10000)"
                        onblur="markDone('sec-klaim', this)"
                    >{{ old('klaim') }}</textarea>
                    <div class="field-footer">
                        @error('klaim')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <span class="char-count" id="c-klaim">0 / 10000</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 8. Abstrak --}}
        <div class="section" id="sec-abstrak">
            <div class="section-header">
                <div class="section-badge">8</div>
                <div>
                    <h2>Abstrak</h2>
                    <p>Gabungan bidang teknik dan ringkasan invensi — <strong>maks. 200 kata</strong></p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="abstrak">Isi Abstrak <span class="req">*</span></label>
                    <textarea
                        id="abstrak"
                        name="abstrak"
                        rows="6"
                        maxlength="2000"
                        placeholder="Invensi ini mengenai [bidang teknik]. [Uraian singkat cara kerja/komponen utama]. Invensi ini bertujuan untuk mengatasi [masalah] dengan cara [solusi]."
                        class="{{ $errors->has('abstrak') ? 'is-invalid' : '' }}"
                        oninput="countChars(this, 'c-abstrak', 2000); countWords(this, 'w-abstrak', 200)"
                        onblur="markDone('sec-abstrak', this)"
                    >{{ old('abstrak') }}</textarea>
                    <div class="field-footer">
                        @error('abstrak')<span class="invalid-feedback">{{ $message }}</span>@else<span></span>@enderror
                        <div style="display:flex;gap:12px;align-items:center">
                            <span class="word-count" id="w-abstrak">0 kata</span>
                            <span class="char-count" id="c-abstrak">0 / 2000</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 9. Gambar --}}
        <div class="section" id="sec-images">
            <div class="section-header">
                <div class="section-badge">9</div>
                <div>
                    <h2>Gambar Invensi <span style="font-weight:400;color:var(--muted);font-size:.8rem;">(opsional)</span></h2>
                    <p>Unggah gambar (PNG / JPG / GIF, maks. 8 MB per file, hingga 20 gambar). Urutan upload menentukan urutan tampil sebagai Gambar 1, 2, 3, …</p>
                </div>
            </div>
            <div class="section-body">
                <div class="form-group">
                    <label for="gambar">Pilih File Gambar
                        <span class="hint">— bisa pilih beberapa sekaligus</span>
                    </label>
                    <input
                        type="file"
                        id="gambar"
                        name="gambar[]"
                        accept="image/png,image/jpeg,image/jpg,image/gif"
                        multiple
                        class="{{ $errors->has('gambar') || $errors->has('gambar.*') ? 'is-invalid' : '' }}"
                        onchange="handleImageSelect(this)"
                        style="display:block;width:100%;padding:10px 14px;border:1.5px dashed var(--border);border-radius:6px;background:var(--bg);font-size:.85rem;cursor:pointer;"
                    >
                    <div class="field-footer">
                        @error('gambar')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        @error('gambar.*')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <span class="char-count" id="c-images">0 file dipilih</span>
                    </div>

                    <div id="imagePreview" style="display:none;margin-top:16px;">
                        <div style="font-size:.78rem;color:var(--muted);margin-bottom:8px;">Pratinjau (urutan = nomor Gambar dalam dokumen):</div>
                        <div id="imagePreviewGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Submit bar ── --}}
        <div class="submit-bar">
            <div class="submit-info">
                Dokumen akan menggunakan format resmi paten:<br>
                <strong>Courier New 12pt · A4 · Line number tiap baris · Klaim & Abstrak di halaman baru</strong>
            </div>
            <button type="submit" class="btn-generate" id="submitBtn">
                <svg viewBox="0 0 24 24" id="btnIcon"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Generate &amp; Download .docx
            </button>
        </div>

        </form>
    </main>
</div>

<script>
// ── Char counter ──
function countChars(el, counterId, max) {
    const n = el.value.length;
    const el2 = document.getElementById(counterId);
    el2.textContent = n + ' / ' + max;
    el2.className = 'char-count' + (n > max * 0.95 ? ' over' : n > max * 0.85 ? ' warn' : '');
}

// ── Word counter ──
function countWords(el, counterId, max) {
    const words = el.value.trim() ? el.value.trim().split(/\s+/).length : 0;
    const el2 = document.getElementById(counterId);
    el2.textContent = words + ' kata';
    el2.style.color = words > max ? 'var(--error)' : words > max * 0.9 ? 'var(--warn)' : 'var(--muted)';
}

// ── Mark sidebar nav as done when field has content ──
function markDone(secId, field) {
    const navItem = document.querySelector('[data-sec="' + secId + '"]');
    if (!navItem) return;
    if (field.value.trim().length > 0) {
        navItem.classList.add('done');
        navItem.querySelector('.num').style.background = '#16a34a';
        navItem.querySelector('.num').style.color = 'white';
    } else {
        navItem.classList.remove('done');
        const isActive = navItem.classList.contains('active');
        navItem.querySelector('.num').style.background = isActive ? 'var(--blue)' : 'var(--border)';
        navItem.querySelector('.num').style.color = isActive ? 'white' : 'var(--muted)';
    }
}

// ── Active nav on scroll ──
const sections = document.querySelectorAll('.section[id]');
const navItems = document.querySelectorAll('.nav-item[data-sec]');
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            navItems.forEach(n => n.classList.remove('active'));
            const active = document.querySelector('[data-sec="' + entry.target.id + '"]');
            if (active) {
                active.classList.add('active');
                if (!active.classList.contains('done')) {
                    active.querySelector('.num').style.background = 'var(--blue)';
                    active.querySelector('.num').style.color = 'white';
                }
            }
        }
    });
}, { threshold: 0.3 });
sections.forEach(s => observer.observe(s));

// ── Image preview ──
function handleImageSelect(input) {
    const counter = document.getElementById('c-images');
    const wrap    = document.getElementById('imagePreview');
    const grid    = document.getElementById('imagePreviewGrid');
    const files   = Array.from(input.files || []);

    counter.textContent = files.length + ' file dipilih';
    grid.innerHTML = '';

    if (files.length === 0) {
        wrap.style.display = 'none';
        markDone('sec-images', { value: '' });
        return;
    }

    wrap.style.display = 'block';
    files.forEach((file, idx) => {
        const card = document.createElement('div');
        card.style.cssText = 'border:1px solid var(--border);border-radius:6px;overflow:hidden;background:var(--white);';
        const img = document.createElement('img');
        img.style.cssText = 'width:100%;height:100px;object-fit:cover;display:block;';
        img.src = URL.createObjectURL(file);
        img.onload = () => URL.revokeObjectURL(img.src);
        const cap = document.createElement('div');
        cap.style.cssText = 'padding:6px 8px;font-size:.7rem;color:var(--muted);border-top:1px solid var(--border);';
        cap.textContent = 'Gambar ' + (idx + 1) + ' · ' + file.name;
        card.appendChild(img);
        card.appendChild(cap);
        grid.appendChild(card);
    });

    markDone('sec-images', { value: 'x' });
}

// ── Submit loading state ──
document.getElementById('patentForm').addEventListener('submit', function(e) {
    const btn = document.getElementById('submitBtn');
    const icon = document.getElementById('btnIcon');
    btn.disabled = true;
    icon.outerHTML = '<svg id="btnIcon" class="spinning" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10" stroke-opacity=".3"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>';
    btn.childNodes[btn.childNodes.length - 1].textContent = ' Membuat dokumen...';
    setTimeout(() => { btn.disabled = false; }, 15000);
});

// ── Init counters (for old() values after validation failure) ──
document.addEventListener('DOMContentLoaded', () => {
    [
        ['judul_invensi', 'c-judul', 500],
        ['bidang_teknik_invensi', 'c-bidang', 5000],
        ['latar_belakang_masalah', 'c-latar', 10000],
        ['uraian_singkat_invensi', 'c-uraian-s', 10000],
        ['uraian_singkat_gambar', 'c-gambar', 5000],
        ['uraian_lengkap_invensi', 'c-uraian-l', 20000],
        ['klaim', 'c-klaim', 10000],
        ['abstrak', 'c-abstrak', 2000],
    ].forEach(([id, cid, max]) => {
        const el = document.getElementById(id);
        if (el && el.value) {
            countChars(el, cid, max);
            markDone(el.closest('.section')?.id, el);
        }
    });
    const abstrak = document.getElementById('abstrak');
    if (abstrak && abstrak.value) countWords(abstrak, 'w-abstrak', 200);
});
</script>
</body>
</html>
