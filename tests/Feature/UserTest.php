<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);

        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_can_create_user(): void
    {
        $this->loginAsAdmin();

        $response = $this->postJson('/api/users', [
            'name' => 'Ana Horvat',
            'email' => 'ana@example.com',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'ana@example.com');

        $this->assertDatabaseHas('users', [
            'name' => 'Ana Horvat',
            'email' => 'ana@example.com',
            'is_admin' => false,
        ]);

        $user = User::where('email', 'ana@example.com')
            ->firstOrFail();

        $this->assertTrue(
            Hash::check('password123', $user->password)
        );
    }

    public function test_admin_can_list_users(): void
    {
        $this->loginAsAdmin();

        User::factory()->count(3)->create();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_admin_can_search_users(): void
    {
        $this->loginAsAdmin();

        $user = User::factory()->create([
            'name' => 'Ana Horvat',
            'email' => 'ana@example.com',
        ]);

        User::factory()->create([
            'name' => 'Marko Horvat',
            'email' => 'marko@example.com',
        ]);

        $this->getJson('/api/users?search=ana@example.com')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $user->id);
    }

    public function test_admin_can_view_user(): void
    {
        $this->loginAsAdmin();

        $user = User::factory()->create();

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_admin_can_update_user(): void
    {
        $this->loginAsAdmin();

        $user = User::factory()->create();

        $this->putJson("/api/users/{$user->id}", [
            'name' => 'Updated Name',
            'email' => $user->email,
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_guest_cannot_access_users(): void
    {
        $this->getJson('/api/users')
            ->assertUnauthorized();
    }

    public function test_regular_user_cannot_list_users(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/users')
            ->assertForbidden();
    }

    public function test_regular_user_can_view_own_profile(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_regular_user_cannot_view_other_profile(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $otherUser = User::factory()->create();

        $this->getJson("/api/users/{$otherUser->id}")
            ->assertForbidden();
    }
}
