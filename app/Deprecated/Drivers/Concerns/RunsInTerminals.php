<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Concerns;

use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\Contracts\AgentDriver;
use App\Deprecated\Drivers\Contracts\TerminalDriver;
use App\Deprecated\Drivers\Dtos\RunExit;
use App\Deprecated\Drivers\Enums\WorkAdmission;
use App\Deprecated\Drivers\Exceptions\TerminalDriverFixed;
use App\Deprecated\Drivers\Exceptions\TerminalStartRefused;
use App\Deprecated\Sessions\Resources\SessionTurnResource;
use PhpOption\None;
use PhpOption\Option;
use App\Deprecated\Drivers\Concerns\ValidatesOfferedSettings;

/**
 * A terminal driver's runs: its own terminal on the host machine runs them, so the journal starts, ends and changes
 * nothing.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements TerminalDriver
 *
 * @deprecated
 */
trait RunsInTerminals
{
    use ValidatesOfferedSettings;

    public function assertStartableByJournal(): void
    {
        throw TerminalStartRefused::forDriver($this);
    }

    public function assertChangeableByJournal(): void
    {
        throw TerminalDriverFixed::forDriver($this);
    }

    public function workAdmission(): WorkAdmission
    {
        return WorkAdmission::HeldForTerminal;
    }

    /**
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurnResource $turn): Option
    {
        return None::create();
    }

    public function stop(AgentSession $session): void {}

    public function endRun(SessionTurnResource $turn): void {}
}
