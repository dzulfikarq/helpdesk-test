<?php

namespace App\Enums;

/**
 * Application roles.
 *
 * - User: submits tickets and can only see their own tickets.
 * - Agent: handles tickets (sees all tickets, changes status, assigns).
 * - Admin: everything an agent can do plus user management.
 */
enum Role: string
{
    case User = 'user';
    case Agent = 'agent';
    case Admin = 'admin';

    /**
     * Whether this role belongs to the support staff (agent or admin).
     */
    public function isStaff(): bool
    {
        return $this === self::Agent || $this === self::Admin;
    }
}
