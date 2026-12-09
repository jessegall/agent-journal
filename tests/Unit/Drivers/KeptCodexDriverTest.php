<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use Tests\TestCase;

/**
 * The kept Codex driver stands beside the Codex driver: it alone keeps its provider between turns, it signs in with
 * Codex's accounts, and only the Codex driver holds accounts and an image of its own.
 */
final class KeptCodexDriverTest extends TestCase
{
    public function test_kept_codex_keeps_its_provider_on_codex_accounts_while_codex_runs_per_turn(): void
    {
        $drivers = $this->app->make(DriverService::class);
        $codex = DriverKey::fromString('codex');
        $kept = DriverKey::fromString('kept-codex');

        $accountDrivers = array_map(self::keyOf(...), $drivers->accountDrivers());

        $this->assertTrue($drivers->keptProtocolOf($kept)->isDefined());
        $this->assertTrue($drivers->keptProtocolOf($codex)->isEmpty());
        $this->assertTrue($drivers->get($kept)->accountsDriver()->equals($codex));
        $this->assertContains('codex', $accountDrivers);
        $this->assertNotContains('kept-codex', $accountDrivers);
    }

    private static function keyOf(ContainerDriver $driver): string
    {
        return $driver->key()->key;
    }
}
