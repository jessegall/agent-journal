<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Gives an agent a session of its driver.
 */
trait SeedsAgentSessions
{
    /**
     * The session of the actor on a driver, as its run recorded it.
     */
    private function sessionOf(Actor $actor): AgentSession
    {
        $tokenHash = DriverRun::hashOf('a-run-token');
        $run = $this->dispatch(
            new CreateDriverRunCommand($actor->actorId(), 'session', $tokenHash, StreamJsonDriver::class),
        );

        $this->dispatch(
            new RecordAgentSessionCommand(
                $actor->actorId(),
                StreamJsonDriver::class,
                'session-one',
                $run->id,
                $this->accountId(),
            ),
        );

        return AgentSession::query()->sole();
    }
}
