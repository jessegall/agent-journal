<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Concerns;

use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Drivers\Contracts\AgentDriver;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Dtos\RunExit;
use App\Deprecated\Drivers\Enums\WorkAdmission;
use App\Deprecated\Sessions\Resources\SessionTurnResource;
use PhpOption\Option;
use App\Deprecated\Drivers\Concerns\ValidatesOfferedSettings;

/**
 * A driver whose turns the journal runs, each in a container of its image.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements ContainerDriver
 *
 * @deprecated
 */
trait RunsInContainers
{
    use ValidatesOfferedSettings;

    public function __construct(private readonly AgentContainerService $containers) {}

    public function assertStartableByJournal(): void {}

    public function assertChangeableByJournal(): void {}

    public function workAdmission(): WorkAdmission
    {
        return WorkAdmission::RunByJournal;
    }

    /**
     * @return Option<RunExit>
     */
    public function exitOf(SessionTurnResource $turn): Option
    {
        return $this->containers->exitOf($turn);
    }

    public function stop(AgentSession $session): void
    {
        $this->containers->stop($session);
    }

    public function endRun(SessionTurnResource $turn): void
    {
        $this->containers->endRun($turn);
    }
}
