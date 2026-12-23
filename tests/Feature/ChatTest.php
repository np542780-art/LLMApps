<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Membuat user yang sudah terverifikasi.
     */
    private function createVerifiedUser(): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    /**
     * Data model Ollama untuk pengujian.
     */
    private function fakeOllamaModels(): array
    {
        return [
            'models' => [
                ['name' => 'llama3.2:3b'],
                ['name' => 'qwen2.5-coder:7b'],
            ],
        ];
    }

    /**
     * Guest tidak boleh mengakses halaman chat.
     */
    public function testGuestCannotAccessChat(): void
    {
        $response = $this->get('/chat');

        $response->assertRedirect('/login');
    }

    /**
     * User yang sudah login dapat mengakses halaman chat.
     */
    public function testAuthenticatedUserCanAccessChat(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        Http::fake([
            '*/api/tags' => Http::response(
                $this->fakeOllamaModels(),
                200
            ),
        ]);

        $response = $this->get('/chat');

        $response->assertOk();

        $this->assertDatabaseHas('chat_sessions', [
            'user_id' => $user->id,
            'title' => 'New Chat',
        ]);
    }

    /**
     * User dapat melihat daftar model dari Ollama.
     */
    public function testAuthenticatedUserCanSeeModelsFromHttp(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        Http::fake([
            '*/api/tags' => Http::response(
                $this->fakeOllamaModels(),
                200
            ),
        ]);

        $response = $this->get('/chat');

        $response->assertOk();

        $response->assertSee('llama3.2:3b');
        $response->assertSee('qwen2.5-coder:7b');
    }

    /**
     * User dapat membuat session dan mengirim pesan.
     */
    public function testAuthenticatedUserCanCreateSessionAndSendMessage(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        Http::fake([
            '*/api/tags' => Http::response(
                $this->fakeOllamaModels(),
                200
            ),

            '*/api/chat' => Http::response([
                'message' => [
                    'content' => 'Hello, how are you?',
                ],
            ], 200),
        ]);

        // Membuat session baru.
        $createResponse = $this->postJson('/chat/sessions', [
            'title' => 'New Chat',
            'model' => 'llama3.2:3b',
        ]);

        $createResponse->assertCreated();

        $sessionId = $createResponse->json('id');

        // Memastikan ID session tersedia.
        $this->assertNotNull($sessionId);

        // Memastikan session tersimpan.
        $this->assertDatabaseHas('chat_sessions', [
            'id' => $sessionId,
            'user_id' => $user->id,
            'model' => 'llama3.2:3b',
        ]);

        // Mengirim pesan ke Ollama.
        $messageResponse = $this->postJson(
            "/chat/sessions/{$sessionId}/messages",
            [
                'content' => 'Hi, Assistant',
            ]
        );

        $messageResponse->assertOk();

        // Memastikan struktur dan isi response user.
        $messageResponse->assertJsonPath(
            'user_message.role',
            'user'
        );

        $messageResponse->assertJsonPath(
            'user_message.content',
            'Hi, Assistant'
        );

        // Memastikan struktur dan isi response assistant.
        $messageResponse->assertJsonPath(
            'assistant_message.role',
            'assistant'
        );

        $messageResponse->assertJsonPath(
            'assistant_message.content',
            'Hello, how are you?'
        );

        // Memastikan pesan tersimpan di database.
        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $sessionId,
            'role' => 'user',
            'content' => 'Hi, Assistant',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $sessionId,
            'role' => 'assistant',
            'content' => 'Hello, how are you?',
        ]);
    }

    /**
     * User tidak dapat mengirim pesan ke session pengguna lain.
     */
    public function testAuthenticatedUserCannotSendMessageToOtherUserSessions(): void
    {
        $user1 = $this->createVerifiedUser();
        $user2 = $this->createVerifiedUser();

        $session = ChatSession::create([
            'user_id' => $user2->id,
            'title' => 'Private Chat',
            'model' => 'llama3.2:3b',
        ]);

        $this->actingAs($user1);

        $response = $this->postJson(
            "/chat/sessions/{$session->id}/messages",
            [
                'content' => 'Hi, Assistant',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('chat_messages', [
            'chat_session_id' => $session->id,
            'content' => 'Hi, Assistant',
        ]);
    }

    /**
     * User tidak dapat menghapus session pengguna lain.
     */
    public function testAuthenticatedUserCannotDeleteOtherUserSessions(): void
    {
        $user1 = $this->createVerifiedUser();
        $user2 = $this->createVerifiedUser();

        $session = ChatSession::create([
            'user_id' => $user2->id,
            'title' => 'Private Chat',
            'model' => 'llama3.2:3b',
        ]);

        $this->actingAs($user1);

        $response = $this->delete(
            "/chat/sessions/{$session->id}"
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('chat_sessions', [
            'id' => $session->id,
            'user_id' => $user2->id,
        ]);
    }

    /**
     * Kegagalan koneksi Ollama ditangani dengan benar.
     */
    public function testKegagalanKoneksiKeOllamaDitangani(): void
    {
        $user = $this->createVerifiedUser();

        $this->actingAs($user);

        Http::fake([
            '*/api/tags' => Http::response(
                $this->fakeOllamaModels(),
                200
            ),

            '*/api/chat' => Http::response([
                'error' => 'Ollama server is offline.',
            ], 502),
        ]);

        // Membuat session.
        $createResponse = $this->postJson('/chat/sessions', [
            'title' => 'New Chat',
            'model' => 'llama3.2:3b',
        ]);

        $createResponse->assertCreated();

        $sessionId = $createResponse->json('id');

        $this->assertNotNull($sessionId);

        // Mengirim pesan ketika Ollama gagal.
        $response = $this->postJson(
            "/chat/sessions/{$sessionId}/messages",
            [
                'content' => 'Hi, Assistant',
            ]
        );

        $response->assertStatus(502);

        $response->assertJson([
            'message' => 'Gagal menghubungi Ollama. Pastikan Ollama berjalan dan model tersedia.',
        ]);

        // Pesan pengguna tetap tersimpan.
        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $sessionId,
            'role' => 'user',
            'content' => 'Hi, Assistant',
        ]);

        // Jawaban assistant tidak tersimpan.
        $this->assertDatabaseMissing('chat_messages', [
            'chat_session_id' => $sessionId,
            'role' => 'assistant',
        ]);
    }
}
