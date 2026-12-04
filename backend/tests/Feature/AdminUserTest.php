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

    public function test_staff_list_returns_agents_and_admins(): void
    {
        User::factory()->agent()->count(2)->create();
        User::factory()->count(2)->create();
        Sanctum::actingAs(User::factory()->agent()->create());

        $this->getJson('/api/v1/staff')->assertOk()->assertJsonCount(3, 'data');
    }
}
