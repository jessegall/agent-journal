<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordAgentSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\TransactionLock;
use App\Engine\Sessions\Dto\RecordAgentSession;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Database\ConnectionInterface;

#[Handles(RecordAgentSessionCommand::class)]
final readonly class RecordAgentSessionHandler extends CommandHandler
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * Records the agent's session on the driver with the id the provider gave it and the image its open run ran on,
     * one record of the agent and driver at a time.
     */
    public function handle(RecordAgentSessionCommand $command, Actor $agent, DriverRun $run): AgentSession
    {
        TransactionLock::named($this->database, "session:{$command->agentId}:{$command->driver}")->acquire();

        $existing = AgentSession::query()->forActor($agent)->onDriver($command->driver)->lockForUpdate()->option();

        $data = RecordAgentSession::from([
            'driver' => $command->driver,
            'providerSessionId' => $command->providerSessionId,
            'programImage' => $run->imageForSession($agent, $command->driver),
        ]);

        return AgentSession::record($agent, $existing, $data);
    }
}
