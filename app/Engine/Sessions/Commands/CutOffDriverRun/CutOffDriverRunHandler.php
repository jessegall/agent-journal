<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CutOffDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\TransactionLock;
use App\Engine\Sessions\Dto\RecordAgentSessionData;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Database\ConnectionInterface;

#[Handles(CutOffDriverRunCommand::class)]
final readonly class CutOffDriverRunHandler extends CommandHandler
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Cuts the run off, after its conversation is kept for the turn that goes on: a worker that died in the first turn of
     * the agent never recorded it.
     */
    public function handle(CutOffDriverRunCommand $command, Actor $actor, DriverRun $run): void
    {
        TransactionLock::named($this->database, "session:{$command->actorId}:{$run->driver}")->acquire();

        if (AgentSession::query()->forActor($actor)->onDriver($run->driver)->doesntExist()) {
            $this->keepSession($actor, $run);
        }

        $run->cutOff($command->contextPercent);
    }

    /**
     * Records the conversation the run's driver named in its hook calls; nothing when it made none.
     */
    private function keepSession(Actor $actor, DriverRun $run): void
    {
        foreach ($run->providerSessionId() as $sessionId) {
            $image = $run->imageForSession($actor, $run->driver);

            AgentSession::record($actor, new RecordAgentSessionData($run->driver, $sessionId, $image));
        }
    }
}
