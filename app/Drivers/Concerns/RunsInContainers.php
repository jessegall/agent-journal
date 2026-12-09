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
use App\Drivers\DriverKey;
use App\Drivers\Dtos\RunExit;
use App\Drivers\Enums\WorkAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Resources\SessionTurnResource;
use PhpOption\Option;

/**
 * A driver whose turns the journal runs, each in a container of its image.
 *
 * @phpstan-require-implements AgentDriver
 * @phpstan-require-implements ContainerDriver
 */
trait RunsInContainers
{
    public function accountsDriver(): DriverKey
    {
        return $this->key();
    }

    use ValidatesOfferedSettings;

    public function __construct(private readonly AgentContainerService $containers) {}

    public function assertStartableByJournal(): void {}

    public function assertChangeableByJournal(): void {}

    public function workAdmission(): WorkAdmission
    {
        return WorkAdmission::RunByJournal;
    }

    public function start(AgentSession $session, SessionTurn $turn): string
    {
        try {
            return $this->containers->run($this, $session, $turn);
        } catch (ImageBuildFailed|MountsRefused $refusal) {
            throw StartRefused::containerUnavailable($refusal);
        }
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
