<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Concerns\CleansUpCopy;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Dto\UsageReporting;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * The driver of a native agent another driver started itself, shown with its provider's mark. It has no place of its
 * own: it works on the machine, or in the container, of the driver it runs in.
 */
abstract readonly class NativeDriver implements Contracts\NativeDriver
{
    use CleansUpCopy;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        $provider = static::provider();

        return new $provider()->mark();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function processLauncher(): string
    {
        return TerminalProcessLauncher::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function usageReporting(): UsageReporting
    {
        return new UsageReporting(
            withoutLimits: new Some('A native agent works inside the turn of the driver it runs in, which reports for both.'),
            withoutTokens: new Some('A native agent works inside the turn of the driver it runs in, which reports for both.'),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function settingsNote(): Option
    {
        return new Some(__('core.drivers.native_settings_note'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function busyWhile(): BusyPeriod
    {
        return BusyPeriod::Turn;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function lifetime(): RunLifetime
    {
        return RunLifetime::Session;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function driverOn(AccountContract $account): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function worksInAgentContainer(): bool
    {
        return false;
    }
}
