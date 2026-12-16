<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StartFreshSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\TransactionLock;
use App\Engine\Drivers\Exceptions\ProgramStartRefused;
use App\Engine\Sessions\Data\SessionVersionData;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\AgentActivity;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Shell\ProcessReader;
use Illuminate\Database\ConnectionInterface;

#[Handles(StartFreshSessionCommand::class)]
final readonly class StartFreshSessionHandler extends CommandHandler
{
    public function __construct(
        private ConnectionInterface $database,
        private DriverRunStore $runs,
        private ProcessReader $processes,
    ) {}

    /**
     * Forgets the session under the agent's turn lock, refused while a turn holds it.
     *
     * @param  StartFreshSessionCommand  $command
     * @param  Actor  $agent
     * @param  SessionVersionData  $data
     *
     * @throws ProgramStartRefused
     */
    public function handle(StartFreshSessionCommand $command, Actor $agent, SessionVersionData $data): void
    {
        $isTurnFree = TransactionLock::named($this->database, "agent-turn:{$command->agentId}")->tryAcquire();
        $session = AgentSession::query()->lockForUpdate()->findOrFail($command->sessionId);

        $activity = AgentActivity::from([
            'isTurnFree' => $isTurnFree,
            'hasOpenRun' => $this->runs->openRunOfActor($command->agentId)->isDefined(),
            'backgroundCommands' => count($this->processes->runningInBackgroundOf($command->agentId)),
        ]);

        $session->forgetFor($agent, $data, $activity);
    }
}
