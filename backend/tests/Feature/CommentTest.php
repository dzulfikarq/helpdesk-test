<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_comment_on_own_ticket(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->for($user, 'reporter')->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => 'Any update on this?'])
            ->assertOk()
            ->assertJsonPath('comment.body', 'Any update on this?');
    }

    public function test_staff_can_comment_on_any_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->agent()->create());

        $this->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => 'Looking into it.'])->assertOk();
    }
}
