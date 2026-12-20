<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionPromptTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_reauthenticate_in_place_using_existing_login(): void
    {
        $staff = User::factory()->create(['role' => 'registration', 'password' => 'test-only-password']);
        $this->getJson('/session/status')->assertOk()->assertJsonPath('user', null)
            ->assertJsonStructure(['token', 'lifetime']);
        $this->postJson('/login', ['email' => $staff->email, 'password' => 'wrong'])->assertUnprocessable();
        $this->assertGuest();
        $this->postJson('/login', ['email' => $staff->email, 'password' => 'test-only-password'])
            ->assertOk()->assertJsonPath('user', $staff->id)->assertJsonPath('role', 'registration')
            ->assertJsonPath('token', csrf_token());
        $this->assertAuthenticatedAs($staff);
        $this->get('/dashboard')->assertOk()->assertSee('إكمال الجلسة')->assertSee('js/session-prompt.js');
        $this->getJson('/session/status')->assertOk()->assertJsonPath('user', $staff->id);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
