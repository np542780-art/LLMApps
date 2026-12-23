<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OllamaService
{
    // Mengambil model default dari konfigurasi
    public function getDefaultModel(): string
    {
        return config('services.ollama.default_model', 'llama3.2:3b');
    }

    // Mengambil daftar model yang tersedia di Ollama
    public function listModels(): array
    {
        $baseUrl = rtrim(config('services.ollama.base_url'), '/');
        $timeout = (int) config('services.ollama.timeout', 120);

        try {
            $response = Http::timeout($timeout)
                ->get($baseUrl . '/api/tags');

            if (!$response->successful()) {
                return [];
            }

            return collect($response->json('models', []))
                ->pluck('name')
                ->filter()
                ->values()
                ->all();

        } catch (\Throwable $e) {
            return [];
        }
    }

    // Mengirim pesan ke Ollama
    public function chat(
        string $model,
        array $messages,
        array $options = []
    ): string {
        $baseUrl = rtrim(config('services.ollama.base_url'), '/');
        $timeout = (int) config('services.ollama.timeout', 120);

        $options = array_filter(
            $options,
            fn ($value) => $value !== null
        );

        // Konversi max_tokens menjadi num_predict
        if (array_key_exists('max_tokens', $options)) {
            $options['num_predict'] = $options['max_tokens'];
            unset($options['max_tokens']);
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => false,
        ];

        if (!empty($options)) {
            $payload['options'] = $options;
        }

        $response = Http::timeout($timeout)
            ->post($baseUrl . '/api/chat', $payload);

        $response->throw();

        return $response->json('message.content') ?? '';
    }
}
