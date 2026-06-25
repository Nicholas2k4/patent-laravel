@extends('patents-llm.layout')

@section('title', 'Daftar Draft Paten LLM')
@section('heading', 'Daftar Draft Paten (LLM)')
@section('subheading', 'Semua draft yang dibuat via hosted LLM (llama/mistral/qwen)')

@section('content')
    <div class="toolbar">
        <div style="font-size:.88rem; color:var(--muted);">
            {{ $drafts->total() }} draft tersimpan
        </div>
        <a href="{{ route('patents-llm.create') }}" class="btn btn-primary">+ Buat Draft Baru</a>
    </div>

    <div class="card">
        @if($drafts->count() === 0)
            <div class="empty">
                Belum ada draft. <a href="{{ route('patents-llm.create') }}" style="color:var(--blue);">Buat draft pertama →</a>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Judul / Ide</th>
                        <th style="width:90px;">Model</th>
                        <th style="width:120px;">Status</th>
                        <th style="width:140px;">Dibuat</th>
                        <th style="width:80px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($drafts as $draft)
                        @php
                            $title = $draft->patent_data['title'] ?? null;
                            $display = $title ?: \Illuminate\Support\Str::limit($draft->idea, 80);
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('patents-llm.show', $draft) }}">{{ $display }}</a>
                            </td>
                            <td><span class="badge badge-model">{{ $draft->model }}</span></td>
                            <td><span class="badge badge-{{ $draft->status }}">{{ $draft->status }}</span></td>
                            <td style="color:var(--muted);">{{ $draft->created_at->diffForHumans() }}</td>
                            <td><a href="{{ route('patents-llm.show', $draft) }}">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{ $drafts->links('vendor.pagination.custom') }}
@endsection
