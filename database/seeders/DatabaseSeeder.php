<?php

declare(strict_types=1);

namespace Database\Seeders;

use Domain\Profiles\Support\BuiltInProfileSeeder;

class DatabaseSeeder extends OutsideCommandsSeeder
{
    /**
     * Seeds the local app with what it needs to run and nothing made up: the inboxes, the built-in profiles, the owner
     * and the local project. Seeding has no request, so its rows are written outside a bus command; every seeder skips
     * what it already made.
     */
    protected function seed(): void
    {
        $this->call(InboxesSeeder::class);
        $this->seedDomain(BuiltInProfileSeeder::class);
        $this->call(OwnerSeeder::class);
        $this->call(LocalProjectSeeder::class);
        $this->call(ScenarioAccountSeeder::class);
    }
}
