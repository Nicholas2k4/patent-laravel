@extends('patents.layout')

@section('title', 'Buat Draft Baru')
@section('heading', 'Buat Draft Paten Baru')
@section('subheading', 'Isi ide & prior art — proses generate berjalan di belakang layar (10–30 menit)')

@section('content')
    <div class="card">
        <div class="card-header"><h2>Detail Invensi</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ route('patents.store') }}">
                @csrf

                <div class="form-group">
                    <label for="patent_type">Tipe Paten <span class="req">*</span></label>
                    <select
                        id="patent_type" name="patent_type"
                        class="{{ $errors->has('patent_type') ? 'is-invalid' : '' }}"
                    >
                        <option value="" disabled {{ old('patent_type') ? '' : 'selected' }}>-- Pilih tipe paten --</option>
                        @foreach (['Sistem','Proses','Metode','Alat','Peralatan','Komposisi','Formula','Sistem dan Metode','Peralatan dan Metode','Metode dan Komposisi','Alat dan Metode','Alat dan Proses','Peralatan dan Proses','Sistem dan Alat','Sistem dan Peralatan'] as $type)
                            <option value="{{ $type }}" {{ old('patent_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                    @error('patent_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label for="idea">Ide Invensi <span class="req">*</span></label>
                    <textarea
                        id="idea" name="idea" rows="6"
                        placeholder="Jelaskan ide invensi Anda secara ringkas: masalah, solusi, komponen utama, manfaat..."
                        class="{{ $errors->has('idea') ? 'is-invalid' : '' }}"
                    >{{ old('idea') }}</textarea>
                    @error('idea')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div class="form-group">
                    <label for="prior_art">Prior Art <span class="req">*</span></label>
                    <textarea
                        id="prior_art" name="prior_art" rows="8"
                        placeholder="Daftar paten atau publikasi terkait yang sudah ada beserta kekurangannya..."
                        class="{{ $errors->has('prior_art') ? 'is-invalid' : '' }}"
                    >{{ old('prior_art') }}</textarea>
                    @error('prior_art')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; padding-top:6px;">
                    <a href="{{ route('patents.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Generate Draft</button>
                </div>
            </form>
        </div>
    </div>
@endsection
