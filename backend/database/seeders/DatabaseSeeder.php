<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds synthetic demo data. All demo accounts use the password `password`
 * (documented in README). Never put real personal data here.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Demo Admin',
            'email' => 'admin@helpdesk.test',
        ]);

        $agents = collect([
            User::factory()->agent()->create(['name' => 'Demo Agent 1', 'email' => 'agent1@helpdesk.test']),
            User::factory()->agent()->create(['name' => 'Demo Agent 2', 'email' => 'agent2@helpdesk.test']),
        ]);

        $users = collect([
            User::factory()->create(['name' => 'Demo User 1', 'email' => 'user1@helpdesk.test']),
            User::factory()->create(['name' => 'Demo User 2', 'email' => 'user2@helpdesk.test']),
            User::factory()->create(['name' => 'Demo User 3', 'email' => 'user3@helpdesk.test']),
        ]);

        $staff = $agents->push($admin);

        foreach ($users as $user) {
            Ticket::factory()
                ->count(12)
                ->for($user, 'reporter')
                ->create()
                ->each(function (Ticket $ticket) use ($user, $staff): void {
                    if (fake()->boolean(60)) {
                        $ticket->assignee()->associate($staff->random())->save();
                    }

                    Comment::factory()
                        ->count(fake()->numberBetween(0, 4))
                        ->for($ticket)
                        ->state(fn () => ['user_id' => fake()->randomElement([$user->id, $staff->random()->id])])
                        ->create();
                });
        }
    }
}
