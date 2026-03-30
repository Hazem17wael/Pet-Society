<?php

namespace Tests\Feature;

use App\Models\TokenReset;
use App\Models\User;

class AuthApiTest extends ApiTestCase
{
    public function test_login_returns_token_for_verified_user(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk();
        $response->assertJsonPath('exist', true);
        $response->assertJsonPath('verified', $response->json('verified'));
        $this->assertNotEmpty($response->json('verified'));
    }

    public function test_verify_otp_verifies_email_and_returns_token(): void
    {
        $user = User::factory()->unverified()->create();

        $otp = '123456';
        TokenReset::create([
            'email' => $user->email,
            'otp' => $otp,
        ]);

        $response = $this->postJson('/api/verify', [
            'otp' => $otp,
        ]);

        $response->assertOk();
        $response->assertJsonPath('verified', true);
        $this->assertNotEmpty($response->json('token'));
    }
}

