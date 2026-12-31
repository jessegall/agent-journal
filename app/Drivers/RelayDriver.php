<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Concerns\CleansUpCopy;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Contracts;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Dto\TurnUsage;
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
    public function turnUsage(string $lines): TurnUsage
    {
        $limits = [];
        $tokens = new None();

        foreach (JsonLine::linesOf($lines) as $line) {
            array_push($limits, ...$this->limitsIn($line));

            $tokens = $this->tokensIn($line)->orElse($tokens);
        }

        return new TurnUsage(UsageLimitData::newestOf(...$limits), $tokens);
    }

    /**
     * The limits one line of the stream reports.
     *
     * @param  JsonLine  $line
     * @return list<UsageLimitData>
     */
    abstract protected function limitsIn(JsonLine $line): array;

    /**
     * The tokens of the turn a line that ends it reports; none for any other line.
     *
     * @param  JsonLine  $line
     * @return Option<int>
     */
    abstract protected function tokensIn(JsonLine $line): Option;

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
    public static function driverOn(AccountContract $account): Option
    {
        $signsInHere = $account->isLocal || $account->provider->signIn()->worksOnOtherMachines();

        return Option::when($signsInHere, $account->provider->relayDriver());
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
