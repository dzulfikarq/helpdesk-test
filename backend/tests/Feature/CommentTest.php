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

    public function test_other_user_cannot_comment_on_ticket(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => 'Unauthorized comment'])->assertForbidden();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_body_is_required_string_and_limited_to_2000_characters(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        $url = "/api/v1/tickets/{$ticket->id}/comments";

        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => ['not', 'a', 'string']])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => str_repeat('x', 2001)])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comment_keeps_literal_html_and_multiline_text(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        $body = "<script>alert('xss')</script>\nSecond line";

        $this->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => $body])
            ->assertOk()->assertJsonPath('comment.body', $body);
        $this->assertDatabaseHas('comments', ['ticket_id' => $ticket->id, 'body' => $body]);
    }
}
