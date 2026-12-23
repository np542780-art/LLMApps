
@extends('adminlte::page')

@section('title', 'AI Chat Ollama')

@section('content_header')
    <h1>AI Chat Ollama</h1>
@stop

@section('content')

@php
    $selectedPersonaId = $activeSession?->ai_persona_id
        ?? $personas->firstWhere('is_default', true)?->id;
@endphp

<div class="row">

    {{-- KOLOM KIRI: RIWAYAT CHAT --}}
    <div class="col-md-4 col-lg-3">
        <div class="card card-primary card-outline history-card">

            <div class="card-header">
                <h3 class="card-title">Riwayat Chat</h3>
            </div>

            <div class="card-body">

                <label for="modelDropdown">Pilih Model AI</label>

                <select class="form-control mb-3" id="modelDropdown">
                    @foreach ($models as $model)
                        <option value="{{ $model }}"
                            @selected($activeSession?->model === $model)>
                            {{ $model }}
                        </option>
                    @endforeach
                </select>

                {{-- PILIH PERSONA --}}
                <label for="personaDropdown">Pilih Persona AI</label>

                <select class="form-control mb-3" id="personaDropdown">
                    <option value="">-- Tanpa Persona --</option>

                    @foreach ($personas as $persona)
                        <option
                            value="{{ $persona->id }}"
                            @selected((string) $selectedPersonaId === (string) $persona->id)
                        >
                            {{ $persona->name }}
                            {{ $persona->is_default ? '(Default)' : '' }}
                        </option>
                    @endforeach
                </select>

                @if ($personas->isEmpty())
                    <small class="text-muted d-block mb-2">
                        Belum ada persona. Silakan buat melalui menu Persona / Agent.
                    </small>
                @endif

                {{-- CHAT BARU --}}
                <button type="button"
                    class="btn btn-primary btn-sm"
                    id="createChatButton">
                    <i class="fas fa-plus-circle"></i> Chat Baru
                </button>

                <hr>

                {{-- RIWAYAT CHAT --}}
                <ul class="list-group list-group-flush">

                    @foreach ($userSessions as $session)
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">

                            <a href="{{ route('chat.index', ['session' => $session->id]) }}"
                               class="text-dark text-truncate mr-2">

                                <i class="far fa-comment-dots"></i>
                                {{ $session->title }}

                            </a>

                            <form action="{{ route('chat.sessions.destroy', $session) }}"
                                  method="POST">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Hapus sesi chat ini?')">

                                    <i class="fas fa-trash"></i>
                                </button>

                            </form>

                        </li>
                    @endforeach

                </ul>

            </div>
        </div>
    </div>

    {{-- KOLOM KANAN: AREA CHAT --}}
    <div class="col-md-8 col-lg-9">

        <div class="card card-primary card-outline chat-card">

            <div class="card-header">

                <h3 class="card-title">
                    <i class="fas fa-robot"></i>

                    {{ $activeSession
                        ? $activeSession->title
                        : 'Halo, perkenalkan dirimu secara singkat.' }}
                </h3>

                @if ($activeSession?->aiPersona)
                    <div class="mt-2">
                        <small class="text-muted">
                            Persona aktif:
                            <strong>{{ $activeSession->aiPersona->name }}</strong>
                        </small>
                    </div>
                @endif

            </div>

            {{-- ISI PERCAKAPAN --}}
            <div class="card-body chat-area" id="chatArea">

                @foreach ($messages as $message)

                    <div class="chat-message
                        {{ $message->role === 'user' ? 'user-message' : 'ai-message' }}">

                        @if ($message->role !== 'user')
                            <strong>AI Assistant</strong>
                        @endif

                        @php
                            $displayContent = $message->content;

                            if ($message->role !== 'user') {
                                $decodedContent = json_decode($message->content, true);

                                if (
                                    json_last_error() === JSON_ERROR_NONE &&
                                    is_array($decodedContent) &&
                                    isset($decodedContent['jawaban']) &&
                                    is_string($decodedContent['jawaban'])
                                ) {
                                    $displayContent = $decodedContent['jawaban'];
                                }
                            }
                        @endphp

                        <div class="message-content">
                            {{ $displayContent }}
                        </div>

                    </div>

                @endforeach

            </div>

            {{-- FORM PESAN --}}
            <div class="card-footer">

                <form id="chatForm">
                    @csrf

                    <div class="input-group">

                        <textarea
                            id="chatInput"
                            class="form-control"
                            rows="2"
                            placeholder="Ketik pesan..."
                            required></textarea>

                        <div class="input-group-append">

                            <button type="submit"
                                class="btn btn-primary"
                                id="chatSubmit">

                                <i class="fas fa-paper-plane"></i> Kirim

                            </button>

                        </div>

                    </div>
                </form>

                <small class="text-muted mt-2 d-block">
                    Model: {{ $activeSession?->model ?? 'Belum dipilih' }}
                </small>

                <div id="loading-indicator" style="display:none;">
                    <small class="text-primary">
                        <i class="fas fa-spinner fa-spin"></i>
                        AI sedang mengetik...
                    </small>
                </div>

            </div>

        </div>

    </div>

</div>

@stop

@section('css')
<style>

    .history-card,
    .chat-card {
        border-radius: 5px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }

    .history-card .card-body {
        min-height: 200px;
    }

    .chat-card {
        min-height: 500px;
    }

    .chat-area {
        height: 375px;
        overflow-y: auto;
        background: #ffffff;
        padding: 15px;
    }

    .chat-message {
        padding: 15px;
        margin-bottom: 15px;
        border-radius: 5px;
        max-width: 85%;
        clear: both;
        word-wrap: break-word;
        white-space: pre-wrap;
    }

    .user-message {
        float: right;
        background: #d2e7ff;
        color: #343a40;
    }

    .ai-message {
        float: left;
        background: #f8f9fa;
        color: #343a40;
        width: 85%;
    }

    .message-content {
        margin-top: 5px;
        line-height: 1.6;
    }

    #chatInput {
        resize: vertical;
    }

    @media (max-width: 767px) {

        .chat-card {
            margin-top: 15px;
        }

        .chat-message {
            max-width: 100%;
            width: 100%;
        }

    }

</style>
@stop

@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const activeSessionId = @json($activeSession?->id);

    const modelDropdown = document.getElementById('modelDropdown');
    const personaDropdown = document.getElementById('personaDropdown');

    const chatForm = document.getElementById('chatForm');
    const chatInput = document.getElementById('chatInput');
    const chatSubmit = document.getElementById('chatSubmit');

    const chatArea = document.getElementById('chatArea');
    const loadingIndicator = document.getElementById('loading-indicator');

    const csrfToken = document.querySelector('input[name="_token"]').value;

    // =====================================
    // MEMBUAT CHAT BARU
    // =====================================

    document.getElementById('createChatButton')
        .addEventListener('click', async function () {

            const button = this;
            button.disabled = true;

            try {

                const response = await fetch('/chat/sessions', {

                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },

                    body: JSON.stringify({

                        title: 'Chat Baru',

                        model: modelDropdown.value,

                        ai_persona_id: personaDropdown.value || null

                    })

                });

                const result = await response.json();

                if (!response.ok) {
                    throw new Error(
                        result.message || 'Gagal membuat sesi chat.'
                    );
                }

                const newSessionId = result.data?.id;

                if (!newSessionId) {
                    throw new Error('ID sesi chat tidak ditemukan.');
                }

                window.location.href = `/chat?session=${newSessionId}`;

            } catch (error) {

                console.error(error);
                alert(error.message);

            } finally {

                button.disabled = false;

            }

        });


    // =====================================
    // MENGIRIM PESAN KE AI
    // =====================================

    chatForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const message = chatInput.value.trim();

        if (!message) return;

        if (!activeSessionId) {

            alert('Buat Chat Baru terlebih dahulu.');

            return;

        }

        chatSubmit.disabled = true;
        loadingIndicator.style.display = 'block';

        try {

            const response = await fetch(
                `/chat/sessions/${activeSessionId}/messages`,
                {

                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },

                    body: JSON.stringify({

                        content: message,

                        model: modelDropdown.value

                    })

                }
            );

            const result = await response.json();

            if (!response.ok) {

                throw new Error(
                    result.message || 'Gagal mengirim pesan.'
                );

            }

            addMessage(
                result.user_message.content,
                'user-message'
            );

            // Ambil hanya properti jawaban dari JSON.
            addMessage(
                extractAnswer(result.assistant_message.content),
                'ai-message',
                true
            );

            chatInput.value = '';

        } catch (error) {

            console.error('Chat error:', error);
            alert(error.message);

        } finally {

            chatSubmit.disabled = false;
            loadingIndicator.style.display = 'none';

        }

    });


    // =====================================
    // MENGAMBIL JAWABAN DARI JSON
    // =====================================

    function extractAnswer(content) {

        try {

            const parsed = JSON.parse(content);

            if (
                parsed &&
                typeof parsed === 'object' &&
                typeof parsed.jawaban === 'string'
            ) {
                return parsed.jawaban;
            }

            return content;

        } catch (error) {

            // Jika bukan JSON, tampilkan teks biasa.
            return content;

        }

    }


    // =====================================
    // MENAMPILKAN PESAN
    // =====================================

    function addMessage(content, className, isAI = false) {

        const messageDiv = document.createElement('div');

        messageDiv.className = `chat-message ${className}`;

        if (isAI) {

            const heading = document.createElement('strong');

            heading.textContent = 'AI Assistant';

            messageDiv.appendChild(heading);

        }

        const contentDiv = document.createElement('div');

        contentDiv.className = 'message-content';

        contentDiv.textContent = content;

        messageDiv.appendChild(contentDiv);

        chatArea.appendChild(messageDiv);

        chatArea.scrollTop = chatArea.scrollHeight;

    }


    // =====================================
    // SCROLL KE PESAN TERAKHIR
    // =====================================

    chatArea.scrollTop = chatArea.scrollHeight;

});
</script>
@stop
