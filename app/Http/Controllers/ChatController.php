<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Services\OllamaService;
use App\Prompts\BankTellerPrompt;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class ChatController extends Controller
{
    protected OllamaService $ollamaService;

    public function __construct(OllamaService $ollamaService)
    {
        $this->ollamaService = $ollamaService;
    }

    /**
     * Menampilkan halaman AI Chat.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // Mengambil sesi chat milik pengguna.
        $userSessions = $user->chatSessions()
            ->with(['messages', 'aiPersona'])
            ->latest()
            ->get();

        $chatSession = null;
        $sessionId = $request->query('session');

        // Mengambil sesi berdasarkan parameter URL.
        if (!empty($sessionId) && is_numeric($sessionId)) {
            $chatSession = $user->chatSessions()
                ->with(['messages', 'aiPersona'])
                ->find($sessionId);
        }

        // Jika sesi tidak ditemukan, gunakan sesi terbaru.
        if (!$chatSession) {
            $chatSession = $user->chatSessions()
                ->with(['messages', 'aiPersona'])
                ->latest()
                ->first();
        }

        // Membuat sesi baru jika belum ada.
        if (!$chatSession) {
            $chatSession = $user->chatSessions()->create([
                'title' => 'New Chat',
                'model' => $this->ollamaService->getDefaultModel(),
            ]);
        }

        // Mengambil daftar model Ollama.
        $models = $this->ollamaService->listModels();

        // Mengambil persona milik pengguna.
        $personas = $user->aiPersonas()
            ->orderBy('name')
            ->get();

        // Mengambil pesan sesi aktif.
        $messages = $chatSession->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $activeSession = $chatSession;

        return view('chat.index', compact(
            'activeSession',
            'chatSession',
            'userSessions',
            'messages',
            'models',
            'personas'
        ));
    }

    /**
     * Membuat sesi chat baru.
     */
    public function storeSessions(
        Request $request
    ): JsonResponse|RedirectResponse {

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'chatTitle' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:100',
            'ai_persona_id' => 'nullable|integer',
        ]);

        $user = Auth::user();

        // Mengambil persona yang dipilih.
        $persona = null;

        if (!empty($validated['ai_persona_id'])) {
            $persona = $user->aiPersonas()
                ->findOrFail($validated['ai_persona_id']);
        } else {
            $persona = $user->aiPersonas()
                ->where('is_default', true)
                ->first();
        }

        // Menentukan model.
        $model = $persona?->default_model
            ?? $validated['model']
            ?? $this->ollamaService->getDefaultModel();

        $title = $validated['title']
            ?? $validated['chatTitle']
            ?? 'New Chat';

        // Mengambil system prompt dan parameter persona.
        $systemPrompt = $persona?->system_prompt;

        // Jika persona Teller, gunakan prompt enterprise.
        if (
            $persona &&
            str_contains(
                strtolower($persona->name),
                'teller'
            )
        ) {
            $systemPrompt = BankTellerPrompt::get();
            $model = 'qwen2.5-coder:7b';
        }

        // Membuat sesi chat.
        $chatSession = $user->chatSessions()->create([
            'title' => $title,
            'model' => $model,

            'ai_persona_id' => $persona?->id,
            'system_prompt' => $systemPrompt,

            'temperature' => $persona?->temperature,
            'top_p' => $persona?->top_p,
            'num_ctx' => $persona?->num_ctx,
            'max_tokens' => $persona?->max_tokens,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $chatSession->id,
                'message' => 'Sesi chat berhasil dibuat.',
                'data' => $chatSession,
            ], 201);
        }

        return redirect()->route('chat.index', [
            'session' => $chatSession->id,
        ]);
    }

    /**
     * Menghapus sesi chat.
     */
    public function destroySessions(
        Request $request,
        ChatSession $chatSession
    ): JsonResponse|RedirectResponse {

        // Memastikan sesi milik pengguna yang login.
        abort_unless(
            (int) $chatSession->user_id === (int) Auth::id(),
            403,
            'Kamu tidak memiliki akses ke sesi chat ini.'
        );

        $chatSession->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Sesi chat berhasil dihapus.',
            ]);
        }

        return redirect()->route('chat.index')
            ->with('success', 'Sesi chat berhasil dihapus.');
    }

    /**
     * Mengirim pesan pengguna ke Ollama.
     */
    public function storeMessages(
        Request $request,
        ChatSession $chatSession
    ): JsonResponse|RedirectResponse {

        // Memastikan sesi milik pengguna yang login.
        abort_unless(
            (int) $chatSession->user_id === (int) Auth::id(),
            403,
            'Kamu tidak memiliki akses ke sesi chat ini.'
        );

        $chatSession->load('aiPersona');

        // Validasi pesan.
        $validated = $request->validate([
            'content' => 'required|string',
            'model' => 'nullable|string|max:100',
        ]);

        // Menentukan persona dan model.
        $persona = $chatSession->aiPersona;

        $model = $persona?->default_model
            ?? $chatSession->model
            ?? $validated['model']
            ?? $this->ollamaService->getDefaultModel();

        $isTeller = $persona &&
            str_contains(strtolower($persona->name), 'teller');

        // Konfigurasi khusus Teller.
        if ($isTeller) {
            $model = 'qwen2.5-coder:7b';

            $chatSession->update([
                'model' => $model,
                'system_prompt' => BankTellerPrompt::get(),
                'temperature' => 0.0,
                'top_p' => 0.9,
                'num_ctx' => 4096,
                'max_tokens' => 500,
            ]);

            $chatSession->refresh();
        }

        // Menyimpan pesan pengguna.
        $userMessage = $chatSession->messages()->create([
            'role' => 'user',
            'content' => $validated['content'],
        ]);

        // Memperbarui judul berdasarkan pesan pertama.
        if (in_array($chatSession->title, ['New Chat', 'Chat Baru'])) {
            $chatSession->update([
                'title' => mb_substr($validated['content'], 0, 100),
            ]);
        }

        // Menyiapkan riwayat percakapan.
        $messagesForOllama = [];

        if (!empty($chatSession->system_prompt)) {
            $messagesForOllama[] = [
                'role' => 'system',
                'content' => $chatSession->system_prompt,
            ];
        }

        $conversationHistory = $chatSession->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($conversationHistory as $message) {
            $messagesForOllama[] = [
                'role' => $message->role,
                'content' => $message->content,
            ];
        }

        // Parameter Ollama.
        $options = [
            'temperature' => $chatSession->temperature,
            'top_p' => $chatSession->top_p,
            'num_ctx' => $chatSession->num_ctx,
            'max_tokens' => $chatSession->max_tokens,
        ];

        // Meminta Ollama menghasilkan JSON untuk Teller.
        if ($isTeller) {
            $options['format'] = 'json';
        }

        try {
            // Mengirim percakapan ke Ollama.
            $answer = $this->ollamaService->chat(
                $model,
                $messagesForOllama,
                $options
            );

            if (trim($answer) === '') {
                throw new \RuntimeException(
                    'Ollama memberikan jawaban kosong.'
                );
            }

            // Memvalidasi JSON khusus Teller.
            if ($isTeller) {
                $decoded = json_decode($answer, true);

                if (
                    !is_array($decoded) ||
                    !isset($decoded['jawaban']) ||
                    !array_key_exists('sumber_ditemukan', $decoded) ||
                    !isset($decoded['tingkat_keyakinan']) ||
                    !is_string($decoded['jawaban']) ||
                    !is_bool($decoded['sumber_ditemukan']) ||
                    !in_array(
                        $decoded['tingkat_keyakinan'],
                        ['tinggi', 'sedang', 'rendah'],
                        true
                    )
                ) {
                    throw new \RuntimeException(
                        'Format JSON jawaban Teller tidak valid.'
                    );
                }

                // Memastikan hanya tiga properti yang disimpan.
                $answer = json_encode([
                    'jawaban' => $decoded['jawaban'],
                    'sumber_ditemukan' => $decoded['sumber_ditemukan'],
                    'tingkat_keyakinan' => $decoded['tingkat_keyakinan'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                if ($answer === false) {
                    throw new \RuntimeException(
                        'Gagal memproses JSON jawaban Teller.'
                    );
                }
            }

            // Menyimpan jawaban AI.
            $assistantMessage = $chatSession->messages()->create([
                'role' => 'assistant',
                'content' => $answer,
            ]);

        } catch (Throwable $e) {

            Log::error('Gagal mengirim pesan ke Ollama', [
                'error' => $e->getMessage(),
                'chat_session_id' => $chatSession->id,
                'model' => $model,
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Gagal menghubungi Ollama. Pastikan Ollama berjalan dan model tersedia.',
                ], 502);
            }

            return back()->withErrors([
                'ollama' => 'Gagal menghubungi Ollama. Pastikan Ollama berjalan dan model tersedia.',
            ]);
        }

        // Response untuk frontend.
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil dikirim.',
                'user_message' => $userMessage,
                'assistant_message' => $assistantMessage,
                'session_title' => $chatSession->fresh()->title,
            ]);
        }

        return redirect()->route('chat.index', [
            'session' => $chatSession->id,
        ]);
    }
}
