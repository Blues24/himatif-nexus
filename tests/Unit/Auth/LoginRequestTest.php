<?php

namespace Tests\Unit\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_rules_expect_email_and_password(): void
    {
        $request = new LoginRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('email', $rules);
        $this->assertArrayHasKey('password', $rules);
        $this->assertEquals(['required', 'string'], $rules['email']);
        $this->assertEquals(['required', 'string'], $rules['password']);
    }

    public function test_throttle_key_uses_email_field(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);
        $request->server->set('REMOTE_ADDR', '127.0.0.1');

        $key = $request->throttleKey();

        $this->assertStringContainsString('test@example.com', $key);
        $this->assertStringContainsString('127.0.0.1', $key);
    }

    public function test_throttle_key_uses_username_field(): void
    {
        $request = LoginRequest::create('/login', 'POST', [
            'email' => 'myusername',
            'password' => 'password',
        ]);
        $request->server->set('REMOTE_ADDR', '127.0.0.1');

        $key = $request->throttleKey();

        $this->assertStringContainsString('myusername', $key);
        $this->assertStringContainsString('127.0.0.1', $key);
    }
}
