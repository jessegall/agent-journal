<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Contracts\DriverCompatibilities;
use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AccountSettingsRequested;
use Illuminate\Container\Attributes\Config;

/**
 * Fills in a claimed start's account settings for a driver the journal runs, from its pinned compatibility; a build
 * or arrangement the real driver has not shown refuses the claim, so no process starts.
 */
final class SupplyAccountSettings implements Listener
{
    public function __construct(
        private DriverCompatibilities $compatibilities,
        #[Config('journal.accounts.root')]
        private string $accountsRoot,
        private DriverProfileRegistry $profiles,
        private DriverCatalogue $drivers,
    ) {}

    public function handle(AccountSettingsRequested $event): void
    {
        $driver = $event->driver;

        if (! $this->drivers->hasFamily($driver)) {
            return;
        }

        $compatibility = $this->compatibilities->for($driver);
        $compatibility->assertStartable();

        $event->settings->pauseFor(
            $compatibility->version,
            $compatibility->binaryDigest,
            $compatibility->arrangement->value,
        );

        $this->profiles->ofFamily($driver)->accountSettings()->fill(
            $event->settings,
            $event->directory,
            $this->accountsRoot,
            $compatibility,
        );
    }
}
