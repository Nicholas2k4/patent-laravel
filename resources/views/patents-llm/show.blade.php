@extends('patents-llm.layout')

@section('title', 'Detail Draft LLM')
@section('heading', 'Draft LLM')
@section('subheading', 'Model: ' . $draft->model . ' • Status: ' . ucfirst($draft->status))

@if(in_array($draft->status, ['processing', 'resuming']))
    @section('meta_refresh')<meta http-equiv="refresh" content="15">@endsection
@endif

@php
    $canResume = $draft->task_id && $draft->status === 'completed';
@endphp

@php
    $fields = [
        'title'                          => 'Judul Invensi',
        'technical_field'                => 'Bidang Teknik Invensi',
        'background_art'                 => 'Latar Belakang Masalah',
        'summary_of_invention'           => 'Uraian Singkat Invensi',
        'brief_description_of_drawing'   => 'Uraian Singkat Gambar',
        'detailed_description'           => 'Uraian Lengkap Invensi',
        'claims'                         => 'Klaim',
        'abstract'                       => 'Abstrak',
    ];
    $rows = [
        'title'                          => 1,
        'technical_field'                => 4,
        'background_art'                 => 8,
        'summary_of_invention'           => 6,
        'brief_description_of_drawing'   => 5,
        'detailed_description'           => 12,
        'claims'                         => 8,
        'abstract'                       => 5,
    ];
@endphp

@section('content')

    {{-- ─── PROCESSING / RESUMING ─── --}}
    @if(in_array($draft->status, ['processing', 'resuming']))
        <div class="card">
            <div class="card-body" style="text-align:center; padding:48px 20px;">
                <div class="spinner"></div>
                <h2 style="font-size:1.05rem; margin-bottom:6px;">
                    {{ $draft->status === 'resuming' ? 'Melanjutkan generasi gambar…' : 'Sedang memproses…' }}
                </h2>
                <p style="font-size:.85rem; color:var(--muted);">
                    model: <strong>{{ $draft->model }}</strong>
                    @if($draft->task_id) • task: {{ $draft->task_id }} @endif
                </p>
                <p style="font-size:.78rem; color:var(--muted); margin-top:14px;">
                    Halaman ini auto-refresh setiap 15 detik.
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
                <form method="POST" action="{{ route('patents-llm.retry', $draft) }}" style="margin-top:14px;">
                    @csrf
                    <button type="submit" class="btn btn-primary">Coba Ulangi</button>
                    <span style="font-size:.78rem; color:var(--muted); margin-left:10px;">
                        Model: {{ $draft->model }}
                    </span>
                </form>
            </div>
        </div>

    {{-- ─── COMPLETED ─── --}}
    @else
        <form method="POST" action="{{ route('patents-llm.update', $draft) }}">
            @csrf
            @method('PUT')

            <div class="toolbar">
                <div style="font-size:.85rem; color:var(--muted);">
                    Edit field di bawah lalu klik Simpan, atau langsung Download (memakai isian terbaru tanpa harus disimpan).
                </div>
                <button type="submit" class="btn btn-success" formaction="{{ route('patents-llm.download', $draft) }}" formnovalidate>⬇ Download .docx</button>
            </div>

            @if($draft->run_summary)
                <div class="alert alert-info" style="font-size:.8rem;">{{ $draft->run_summary }} [{{ $draft->task_id }}]</div>
            @endif

            <div class="card">
                <div class="card-header"><h2>Field Patent</h2></div>
                <div class="card-body">
                    @foreach($fields as $key => $label)
                        <div class="form-group">
                            <label for="{{ $key }}">{{ $label }}</label>
                            <textarea id="{{ $key }}" name="{{ $key }}" rows="{{ $rows[$key] }}">{{ old($key, $draft->patent_data[$key] ?? '') }}</textarea>
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px;">
                <a href="{{ route('patents-llm.index') }}" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>

        @if(!empty($draft->image_paths) || $canResume)
            <div class="card">
                <div class="card-header">
                    <h2>Gambar</h2>
                    @if($canResume)
                        <form method="POST" action="{{ route('patents-llm.resume-figures', $draft) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn btn-primary"
                                onclick="return confirm('Lanjutkan generate gambar yang belum ada? Gambar existing tidak akan ditimpa, dan proses ini hanya memanggil image generator (tidak re-run LLM text).');">
                                ↻ Resume Gambar
                            </button>
                        </form>
                    @endif
                </div>
                <div class="card-body">
                    @if(!empty($draft->image_paths))
                        <div class="imgs">
                            @foreach($draft->image_paths as $path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="figure">
                            @endforeach
                        </div>
                    @else
                        <div style="color:var(--muted); font-size:.85rem;">
                            Belum ada gambar yang berhasil di-generate. Klik <em>Resume Gambar</em> untuk mencoba lagi.
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if(!empty($draft->prior_art))
            <div class="card">
                <div class="card-header"><h2>Prior Art (referensi backend)</h2></div>
                <div class="card-body">
                    @foreach($draft->prior_art as $pa)
                        <div class="prior-art-item">
                            <div class="pa-head">
                                <span>{{ $pa['patent_id'] ?? '—' }} {{ $pa['patent_title'] ?? '' }}</span>
                                @if(isset($pa['score']))
                                    <span class="pa-score">score: {{ number_format((float) $pa['score'], 3) }}</span>
                                @endif
                            </div>
                            <div class="pa-abs">{{ $pa['patent_abstract'] ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

@endsection
