<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Agents\Models\AgentSession;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Enums\WorkAdmission;
use App\Drivers\Exceptions\TerminalDriverFixed;
use App\Drivers\Exceptions\TerminalStartRefused;
use App\Sessions\Models\SessionTurn;
use PhpOption\None;
use PhpOption\Option;

/**
 * A terminal driver's runs: its own terminal on the host machine runs them, so the journal starts, ends and changes
 * nothing.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements TerminalDriver
 */
trait RunsInTerminals
{
    use ChecksOfferedSettings;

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

    public function start(AgentSession $session, SessionTurn $turn, AgentContainerAccess $access): string
    {
        throw TerminalStartRefused::forDriver($this);
    }

    public function startDigest(AgentSession $session, SessionTurn $turn): string
    {
        throw TerminalStartRefused::forDriver($this);
    }

    /**
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option
    {
        return None::create();
    }

    public function stop(AgentSession $session): void {}

    public function endRun(SessionTurn $turn): void {}
}
