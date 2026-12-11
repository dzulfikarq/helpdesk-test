<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_users(): void
    {
        User::factory()->count(5)->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/admin/users')->assertOk()->assertJsonPath('meta.total', 6);
    }

    public function test_admin_can_change_role_of_another_user(): void
    {
        $target = User::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/users/{$target->id}/role", ['role' => 'agent'])
            ->assertOk()
            ->assertJsonPath('data.role', 'agent');
    }

    public function test_regular_user_cannot_change_their_own_or_another_users_role(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->patchJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'admin'])->assertForbidden();
        $this->patchJson("/api/v1/admin/users/{$target->id}/role", ['role' => 'admin'])->assertForbidden();

        $this->assertSame('user', $user->fresh()->role->value);
        $this->assertSame('user', $target->fresh()->role->value);
    }

    public function test_agent_cannot_list_users_or_change_roles(): void
    {
        $agent = User::factory()->agent()->create();
        $target = User::factory()->create();
        Sanctum::actingAs($agent);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->patchJson("/api/v1/admin/users/{$target->id}/role", ['role' => 'admin'])->assertForbidden();
        $this->assertSame('user', $target->fresh()->role->value);
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/v1/admin/users/{$admin->id}/role", ['role' => 'user'])->assertForbidden();
        $this->assertSame('admin', $admin->fresh()->role->value);
    }

    public function test_staff_list_returns_agents_and_admins(): void
    {
        User::factory()->agent()->count(2)->create();
        User::factory()->count(2)->create();
        Sanctum::actingAs(User::factory()->agent()->create());

        $this->getJson('/api/v1/staff')->assertOk()->assertJsonCount(3, 'data');
    }
}
