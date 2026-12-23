<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonaValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_temperature_and_top_p_out_of_range_are_rejected(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->postJson('/personas', [
            'name' => 'Customer Service',
            'description' => 'Persona untuk layanan pelanggan',
            'system_prompt' => 'Kamu adalah asisten layanan pelanggan.',
            'default_model' => 'llama3.2:3b',
            'temperature' => 2.5,
            'top_p' => 1.2,
            'num_ctx' => 4096,
            'max_tokens' => 200,
        ]);

        $response->assertUnprocessable();

        $response->assertJsonValidationErrors([
            'temperature',
            'top_p',
        ]);
    }
}