<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Each kept driver stands beside the driver it runs as: it alone keeps its provider between turns, it signs in with
 * that driver's accounts, and only that driver holds accounts and an image of its own.
 */
final class KeptDriversTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function keptDrivers(): array
    {
        return [
            'kept Claude Code' => ['kept-claude', 'claude'],
            'kept Codex' => ['kept-codex', 'codex'],
        ];
    }

    #[DataProvider('keptDrivers')]
    public function test_a_kept_driver_keeps_its_provider_on_the_accounts_of_the_driver_that_runs_per_turn(
        string $keptKey,
        string $perTurnKey,
    ): void {
        $drivers = $this->app->make(DriverService::class);
        $kept = DriverKey::fromString($keptKey);
        $perTurn = DriverKey::fromString($perTurnKey);

        $accountDrivers = array_map(self::keyOf(...), $drivers->accountDrivers());

        $this->assertTrue($drivers->keptProtocolOf($kept)->isDefined());
        $this->assertTrue($drivers->keptProtocolOf($perTurn)->isEmpty());
        $this->assertTrue($drivers->get($kept)->accountsDriver()->equals($perTurn));
        $this->assertContains($perTurnKey, $accountDrivers);
        $this->assertNotContains($keptKey, $accountDrivers);
    }

    private static function keyOf(ContainerDriver $driver): string
    {
        return $driver->key()->key;
    }
}
