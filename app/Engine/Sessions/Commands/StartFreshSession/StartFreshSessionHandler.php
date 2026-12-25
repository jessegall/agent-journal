<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StartFreshSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\TransactionLock;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Data\SessionVersionData;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\AgentActivity;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Shell\Contracts\ProcessReader;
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
     * @throws DriverStartRefused
     */
    public function handle(StartFreshSessionCommand $command, Actor $agent, SessionVersionData $data): void
    {
        $isTurnFree = TransactionLock::named($this->database, "agent-turn:{$command->agentId}")->tryAcquire();
        $session = AgentSession::query()->lockForUpdate()->findOrFail($command->sessionId);

        $hasOpenRun = $this->runs->exists(DriverRunFilters::byActors($command->agentId)->open());
        $processes = $this->processes->runningInBackgroundOf($command->agentId);
        $activity = new AgentActivity($isTurnFree, $hasOpenRun, count($processes));

        $session->forgetFor($agent, $data, $activity);
    }
}
