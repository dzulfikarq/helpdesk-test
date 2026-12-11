<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_own_tickets_in_list(): void
    {
        $user = User::factory()->create();
        Ticket::factory()->count(2)->for($user, 'reporter')->create();
        Ticket::factory()->count(3)->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tickets')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_staff_sees_all_tickets(): void
    {
        Ticket::factory()->count(4)->create();
        Sanctum::actingAs(User::factory()->agent()->create());

        $this->getJson('/api/v1/tickets')->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_list_includes_comment_count(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create();
        Comment::factory()->count(3)->for($ticket)->create();
        Sanctum::actingAs($agent);

        $this->getJson('/api/v1/tickets')->assertOk()->assertJsonPath('data.0.comments_count', 3);
    }

    public function test_list_can_be_searched_by_title(): void
    {
        $user = User::factory()->create();
        Ticket::factory()->for($user, 'reporter')->create(['title' => 'Printer on floor 3 broken']);
        Ticket::factory()->for($user, 'reporter')->create(['title' => 'VPN cannot connect']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/tickets?q=printer')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_user_can_create_ticket(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/tickets', [
            'title' => 'Laptop does not boot',
            'description' => 'Black screen after the BIOS logo.',
            'priority' => 'high',
        ])->assertOk()->assertJsonPath('title', 'Laptop does not boot');

        $this->assertDatabaseHas('tickets', ['title' => 'Laptop does not boot', 'user_id' => $user->id]);
    }

    public function test_owner_can_view_ticket_with_comments(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user, 'reporter')->create();
        Comment::factory()->count(2)->for($ticket)->create();
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.comments');
    }

    public function test_owner_can_edit_open_ticket(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user, 'reporter')->create(['status' => TicketStatus::Open]);
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/tickets/{$ticket->id}", ['title' => 'Updated title here'])
            ->assertOk()->assertJsonPath('data.title', 'Updated title here');
    }

    public function test_agent_can_change_status_and_assignment(): void
    {
        $agent = User::factory()->agent()->create();
        $ticket = Ticket::factory()->create(['status' => TicketStatus::Open]);
        Sanctum::actingAs($agent);

        $this->patchJson("/api/v1/tickets/{$ticket->id}/manage", [
            'status' => 'in_progress',
            'assigned_to' => $agent->id,
        ])->assertOk();

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
        $this->assertSame($agent->id, $ticket->fresh()->assigned_to);
    }

    public function test_regular_user_cannot_manage_ticket_status_or_assignment(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ticket = Ticket::factory()->for($owner, 'reporter')->create(['status' => TicketStatus::Open]);
        Sanctum::actingAs($other);

        $this->patchJson("/api/v1/tickets/{$ticket->id}/manage", ['status' => 'resolved'])->assertForbidden();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);

        Sanctum::actingAs($owner);
        $this->patchJson("/api/v1/tickets/{$ticket->id}/manage", ['status' => 'resolved'])->assertForbidden();
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }
}
