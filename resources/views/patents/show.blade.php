@extends('patents.layout')

@section('title', 'Detail Draft #' . $draft->id)
@section('heading', 'Draft #' . $draft->id)
@section('subheading', 'Status: ' . ucfirst($draft->status))

@if($draft->status === 'processing')
    @section('meta_refresh')<meta http-equiv="refresh" content="15">@endsection
@endif

@php
    $fields = [
        'title'                          => 'Judul Invensi',
        'technical_field'                => 'Bidang Teknik Invensi',
        'background'                     => 'Latar Belakang Masalah',
        'summary_of_invention'           => 'Uraian Singkat Invensi',
        'brief_description_of_drawings'  => 'Uraian Singkat Gambar',
        'detailed_description'           => 'Uraian Lengkap Invensi',
        'claims'                         => 'Klaim',
        'abstract'                       => 'Abstrak',
    ];
    $rows = [
        'title'                          => 1,
        'technical_field'                => 4,
        'background'                     => 8,
        'summary_of_invention'           => 6,
        'brief_description_of_drawings'  => 5,
        'detailed_description'           => 12,
        'claims'                         => 8,
        'abstract'                       => 5,
    ];
@endphp

@section('content')

    {{-- ─── PROCESSING ─── --}}
    @if($draft->status === 'processing')
        <div class="card">
            <div class="card-body" style="text-align:center; padding:48px 20px;">
                <div class="spinner"></div>
                <h2 style="font-size:1.05rem; margin-bottom:6px;">Sedang memproses…</h2>
                <p style="font-size:.85rem; color:var(--muted);">
                    task: {{ $draft->manus_task_id ?? '—' }}
                </p>
                <p style="font-size:.78rem; color:var(--muted); margin-top:14px;">
                    Halaman ini auto-refresh setiap 15 detik. Generate biasa makan 10–30 menit.
                </p>
            </div>
        </div>

    {{-- ─── FAILED ─── --}}
    @elseif($draft->status === 'failed')
        <div class="card">
            <div class="card-header"><h2 style="color:var(--error);">Generate Gagal</h2></div>
            <div class="card-body">
                <div class="alert alert-error">
                    <div><pre style="white-space:pre-wrap; font-family:inherit; font-size:.85rem;">{{ $draft->error ?? 'Unknown error' }}</pre></div>
                </div>
                <form method="POST" action="{{ route('patents.retry', $draft) }}" style="margin-top:14px;">
                    @csrf
                    <button type="submit" class="btn btn-primary">Coba Ulangi</button>
                    <span style="font-size:.78rem; color:var(--muted); margin-left:10px;">
                        @if($draft->manus_task_id) Resume dari task: {{ $draft->manus_task_id }} @endif
                    </span>
                </form>
            </div>
        </div>

    {{-- ─── COMPLETED ─── --}}
    @else
        <form method="POST" action="{{ route('patents.update', $draft) }}">
            @csrf
            @method('PUT')

            <div class="toolbar">
                <div style="font-size:.85rem; color:var(--muted);">
                    Edit field di bawah lalu klik Simpan, atau langsung Download (memakai isian terbaru tanpa harus disimpan).
                </div>
                <button type="submit" class="btn btn-success" formaction="{{ route('patents.download', $draft) }}" formnovalidate>⬇ Download .docx</button>
            </div>

            <div class="card">
                <div class="card-header"><h2>Field Patent</h2></div>
                <div class="card-body">
                    @foreach($fields as $key => $label)
                        <div class="form-group">
                            <label for="{{ $key }}">{{ $label }}</label>
                            @if($key === 'title')
                                <input type="text" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $draft->patent_data[$key] ?? '') }}">
                            @else
                                <textarea id="{{ $key }}" name="{{ $key }}" rows="{{ $rows[$key] }}">{{ old($key, $draft->patent_data[$key] ?? '') }}</textarea>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px;">
                <a href="{{ route('patents.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>

        @if(!empty($draft->image_paths))
            <div class="card">
                <div class="card-header"><h2>Gambar</h2></div>
                <div class="card-body">
                    <div class="imgs">
                        @foreach($draft->image_paths as $path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="figure">
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- @if($draft->credits_note)
            <div class="footer-note">{{ $draft->credits_note }}</div>
        @endif --}}
    @endif

@endsection
