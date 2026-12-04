<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/**
 * Authorization rules for tickets.
 *
 * Business rules:
 * - A regular user may only access tickets they reported.
 * - Staff (agent/admin) may access every ticket.
 * - Reporters may edit title/description/priority only while the ticket is open.
 * - Only staff may change status or assignment.
 */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $ticket->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return $ticket->user_id === $user->id && $ticket->status === TicketStatus::Open;
    }

    public function manage(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
