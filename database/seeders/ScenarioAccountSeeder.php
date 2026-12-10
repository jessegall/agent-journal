<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Deprecated\Accounts\Commands\EnsureScenarioAccount\EnsureScenarioAccountCommand;
use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Drivers\Scenario\ScenarioDriver;
use Illuminate\Database\Seeder;

/**
 * Gives a local app the Scenario replay account, signed in, so it can always be chosen for testing; only where the
 * scenario driver runs, and seeding again makes nothing twice.
 */
final class ScenarioAccountSeeder extends Seeder
{
    public function run(DriverService $drivers, JournalCommandDispatcher $commands): void
    {
        if (! $drivers->hasContainerDriver(DriverKey::fromString(ScenarioDriver::KEY))) {
            return;
        }

        $commands->run('scenario account', new EnsureScenarioAccountCommand());
    }
}
