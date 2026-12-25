<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Concerns\CleansUpCopy;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Enums\BusyPeriod;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * A driver the terminal of a parent runs once for each prompt, shown with its provider's mark, whose background
 * processes run beside that terminal.
 */
abstract readonly class RelayDriver implements Contracts\RelayDriver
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
    public static function settingsNote(): Option
    {
        return None::create();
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
        return RunLifetime::Work;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function driverOn(AccountResource $account): Option
    {
        return Option::when($account->isLocal, $account->provider->relayDriver());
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
