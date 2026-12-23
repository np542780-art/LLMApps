@extends('adminlte::page')

@section('title', 'AI Persona')

@section('content_header')
    <h1>Persona / Agent</h1>
@stop

@section('content')

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar AI Persona</h3>

        <div class="card-tools">
            <a href="{{ route('personas.create') }}"
   class="btn btn-primary btn-sm">
    <i class="fas fa-plus"></i> Tambah Persona
</a>
        </div>
    </div>

    <div class="card-body">

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($personas->isEmpty())
            <div class="text-center py-4">
                <i class="fas fa-robot fa-3x text-muted mb-3"></i>
                <h5>Belum Ada AI Persona</h5>
                <p class="text-muted">
                    Silakan tambahkan AI Persona untuk mulai menggunakannya.
                </p>
            </div>
        @else

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Persona</th>
                            <th>Model</th>
                            <th>Temperature</th>
                            <th>Status</th>
                            <th width="180">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($personas as $persona)
                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    <strong>{{ $persona->name }}</strong>
                                    <br>
                                    <small class="text-muted">
                                        {{ $persona->description }}
                                    </small>
                                </td>

                                <td>
                                    {{ $persona->default_model ?: 'Model default' }}
                                </td>

                                <td>{{ $persona->temperature }}</td>

                                <td>
                                    @if($persona->is_default)
                                        <span class="badge badge-success">
                                            Default
                                        </span>
                                    @else
                                        <span class="badge badge-secondary">
                                            Biasa
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <a href="{{ route('personas.edit', $persona->id) }}"
                                       class="btn btn-warning btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>

                                    <form action="{{ route('personas.destroy', $persona->id) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus persona ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-danger btn-sm">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        @endif

    </div>
</div>

@stop
