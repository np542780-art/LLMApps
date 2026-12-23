
@extends('adminlte::page')

@section('title', 'Tambah AI Persona')

@section('content_header')
    <h1>Tambah AI Persona</h1>
@stop

@section('content')

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-robot mr-2"></i>
            Form Tambah Persona
        </h3>
    </div>

    <form action="{{ route('personas.store') }}" method="POST">
        @csrf

        <div class="card-body">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Terjadi kesalahan!</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="form-group">
                <label for="name">Nama Persona</label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    class="form-control"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Customer Service"
                    required
                >
            </div>

            <div class="form-group">
                <label for="description">Deskripsi</label>
                <textarea
                    name="description"
                    id="description"
                    class="form-control"
                    rows="2"
                    placeholder="Masukkan deskripsi persona"
                >{{ old('description') }}</textarea>
            </div>

            <div class="form-group">
                <label for="system_prompt">System Prompt</label>
                <textarea
                    name="system_prompt"
                    id="system_prompt"
                    class="form-control"
                    rows="6"
                    placeholder="Tuliskan instruksi atau peran yang harus dijalankan AI..."
                    required
                >{{ old('system_prompt') }}</textarea>
                <small class="text-muted">
                    Berisi instruksi utama yang mengatur perilaku dan jawaban AI.
                </small>
            </div>

            <div class="form-group">
                <label for="default_model">Default Model Ollama</label>
                <input
                    type="text"
                    name="default_model"
                    id="default_model"
                    class="form-control"
                    value="{{ old('default_model', 'llama3.2:3b') }}"
                    placeholder="Contoh: llama3.2:3b"
                >
            </div>

            <hr>

            <h5 class="mb-3">Pengaturan Parameter AI</h5>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="temperature">Temperature</label>
                        <input
                            type="number"
                            name="temperature"
                            id="temperature"
                            class="form-control"
                            value="{{ old('temperature', 0.7) }}"
                            min="0"
                            max="2"
                            step="0.1"
                            required
                        >
                        <small class="text-muted">
                            Mengatur tingkat variasi jawaban AI (0–2).
                        </small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="top_p">Top P</label>
                        <input
                            type="number"
                            name="top_p"
                            id="top_p"
                            class="form-control"
                            value="{{ old('top_p', 0.9) }}"
                            min="0"
                            max="1"
                            step="0.1"
                            required
                        >
                        <small class="text-muted">
                            Mengatur variasi pemilihan kata (0–1).
                        </small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="num_ctx">Context Length (Num Ctx)</label>
                        <input
                            type="number"
                            name="num_ctx"
                            id="num_ctx"
                            class="form-control"
                            value="{{ old('num_ctx', 4096) }}"
                            min="512"
                            max="32768"
                            step="1"
                            required
                        >
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label for="max_tokens">Maximum Tokens</label>
                        <input
                            type="number"
                            name="max_tokens"
                            id="max_tokens"
                            class="form-control"
                            value="{{ old('max_tokens') }}"
                            min="1"
                            max="8192"
                            placeholder="Contoh: 2048"
                        >
                        <small class="text-muted">
                            Boleh dikosongkan jika tidak ingin membatasi token.
                        </small>
                    </div>
                </div>
            </div>

            <div class="form-group mt-2">
                <div class="custom-control custom-checkbox">
                    <input
                        type="checkbox"
                        name="is_default"
                        id="is_default"
                        value="1"
                        class="custom-control-input"
                        {{ old('is_default') ? 'checked' : '' }}
                    >
                    <label class="custom-control-label" for="is_default">
                        Jadikan Persona Default
                    </label>
                </div>
            </div>

        </div>

        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i>
                Simpan Persona
            </button>

            <a href="{{ route('personas.index') }}"
               class="btn btn-secondary">
                <i class="fas fa-arrow-left mr-1"></i>
                Kembali
            </a>
        </div>
    </form>
</div>

@stop
