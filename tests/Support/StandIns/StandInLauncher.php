<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Contracts\TerminalConnection;
use App\Engine\Drivers\DriverProcessOptions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use LogicException;
use Override;

/**
 * Starts a stand-in in the place of each program.
 */
final class StandInLauncher implements DriverLauncher
{
    /**
     * @var list<DriverProcessOptions>
     */
    public array $starts = [];

    /**
     * @param  Closure(DriverProcessOptions): ProgramStandIn  $program
     */
    public function __construct(private readonly Closure $program) {}

    #[Override]
    public function start(DriverProcessOptions $start): DriverConnection
    {
        $this->starts[] = $start;

        return ($this->program)($start);
    }

    #[Override]
    public function startTerminal(DriverProcessOptions $start): TerminalConnection
    {
        throw new LogicException('No terminal stands in here.');
    }

    #[Override]
    public function endOpenDrivers(string $actorId): void {}

    #[Override]
    public function isAgentContainerAtWork(string $actorId): bool
    {
        return false;
    }

    #[Override]
    public function stopAgentContainer(string $actorId): void {}

    #[Override]
    public function stepsOf(DriverProcessOptions $start): array
    {
        return [];
    }

    #[Override]
    public function assertImageReady(AccountProvider $provider): void {}

    #[Override]
    public function driverImageFor(Actor $actor, AccountProvider $provider, Option $session = new None()): Option
    {
        return new None();
    }
}
