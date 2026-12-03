<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Agents\Models\AgentSession;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Dtos\RunExit;
use App\Sessions\Models\SessionTurn;
use PhpOption\Option;

/**
 * A driver whose turns the journal runs, each in a container of its image.
 *
 * @phpstan-require-implements \App\Drivers\Contracts\AgentDriver
 */
trait RunsInContainers
{
    public function __construct(private readonly AgentContainerService $containers) {}

    public function start(AgentSession $session, SessionTurn $turn): string
    {
        return $this->containers->run($this, $session, $turn);
    }

    /**
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurn $turn): Option
    {
        return $this->containers->exitOf($turn);
    }

    public function stop(AgentSession $session): void
    {
        $this->containers->stop($session);
    }

    public function endRun(SessionTurn $turn): void
    {
        $this->containers->endRun($turn);
    }
}
