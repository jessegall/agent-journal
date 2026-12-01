<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds the local app with what it needs to run and nothing made up: the inboxes, the built-in profiles, the owner
     * and the local project. Seeding has no request, so its rows are written outside a bus command; every seeder skips
     * what it already made.
     */
    public function run(): void
    {
        $this->call(OutsideCommandsSeeder::class);
        $this->call(InboxesSeeder::class);
        $this->call(ProfilesSeeder::class);
        $this->call(OwnerSeeder::class);
        $owner = $this->container->make(OwnerSeeder::class)->owner();
        $this->callWith(LocalProjectSeeder::class, ['owner' => $owner]);
    }
}
