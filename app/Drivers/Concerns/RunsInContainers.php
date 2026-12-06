<?php

declare(strict_types=1);

namespace App\Drivers\Concerns;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Docker\Exceptions\ImageBuildFailed;
use App\Docker\Exceptions\MountsRefused;
use App\Drivers\AgentContainerService;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\AgentContainerAccess;
use App\Drivers\Enums\WorkAdmission;
use App\Sessions\Models\SessionTurn;
use PhpOption\Option;

/**
 * A driver whose turns the journal runs, each in a container of its image.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements ContainerDriver
 */
trait RunsInContainers
{
    public function __construct(private readonly AgentContainerService $containers) {}

    public function assertStartableByJournal(): void {}

    public function assertChangeableByJournal(): void {}

    public function workAdmission(): WorkAdmission
    {
        return WorkAdmission::RunByJournal;
    }

    public function start(AgentSession $session, SessionTurn $turn, AgentContainerAccess $access): string
    {
        try {
            return $this->containers->run($this, $session, $turn, $access);
        } catch (ImageBuildFailed|MountsRefused $refusal) {
            throw StartRefused::containerUnavailable($refusal);
        }
    }

    public function startDigest(AgentSession $session, SessionTurn $turn): string
    {
        return $this->containers->startDigest($this, $session, $turn);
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
