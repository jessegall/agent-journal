<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Bus\OutsideCommandAllowance;
use Illuminate\Database\Seeder;

final class OutsideCommandsSeeder extends Seeder
{
    /**
     * Seeds the local app with what it needs to run and nothing made up: the inboxes, the built-in profiles, the owner
     * and the local project. Seeding has no request, so its rows are written outside a bus command; every seeder skips
     * what it already made.
     */
    public function run(OutsideCommandAllowance $outsideCommands): void
    {
        $wasAllowed = $outsideCommands->isAllowed();
        $outsideCommands->allow();

        try {
            $this->call(InboxesSeeder::class);
            $this->call(ProfilesSeeder::class);
            $this->call(OwnerSeeder::class);
            $this->call(LocalProjectSeeder::class);
            $this->call(ScenarioAccountSeeder::class);
        } finally {
            if (! $wasAllowed) {
                $outsideCommands->forbid();
            }
        }
    }
}
