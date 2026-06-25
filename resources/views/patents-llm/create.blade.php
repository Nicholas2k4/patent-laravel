@extends('patents-llm.layout')

@section('title', 'Buat Draft LLM Baru')
@section('heading', 'Buat Draft Paten (LLM) Baru')
@section('subheading', 'Pilih model LLM & isi abstrak')

@section('content')
    <div class="card">
        <div class="card-header"><h2>Detail Invensi</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('patents-llm.store') }}">
                @csrf

                <div class="form-group">
                    <label for="model">Model LLM <span class="req">*</span></label>
                    <select
                        id="model" name="model"
                        class="{{ $errors->has('model') ? 'is-invalid' : '' }}"
                    >
                        <option value="" disabled {{ old('model') ? '' : 'selected' }}>-- Pilih model --</option>
                        @foreach ($models as $m)
                            <option value="{{ $m }}" {{ old('model') === $m ? 'selected' : '' }}>{{ ucfirst($m) }}</option>
                        @endforeach
                    </select>
                    @error('model')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label for="patent_type">Tipe Paten <span class="req">*</span></label>
                    <select
                        id="patent_type" name="patent_type"
                        class="{{ $errors->has('patent_type') ? 'is-invalid' : '' }}"
                    >
                        <option value="" disabled {{ old('patent_type') ? '' : 'selected' }}>-- Pilih tipe paten --</option>
                        @foreach ($patentTypes as $type)
                            <option value="{{ $type }}" {{ old('patent_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                    @error('patent_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label for="idea">Ide Invensi / Abstrak <span class="req">*</span></label>
                    <textarea
                        id="idea" name="idea" rows="8"
                        placeholder="Jelaskan ide invensi Anda secara ringkas: masalah, solusi, komponen utama, manfaat..."
                        class="{{ $errors->has('idea') ? 'is-invalid' : '' }}"
                    >{{ old('idea') }}</textarea>
                    @error('idea')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; padding-top:6px;">
                    <a href="{{ route('patents-llm.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Generate Draft</button>
                </div>
            </form>
        </div>
    </div>
@endsection
