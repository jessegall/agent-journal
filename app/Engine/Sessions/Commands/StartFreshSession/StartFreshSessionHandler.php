<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StartFreshSession;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Exceptions\DriverStartRefused;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Data\SessionVersionData;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\AgentActivity;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\TurnLock;
use App\Engine\Shell\Contracts\ProcessReader;

#[Handles(StartFreshSessionCommand::class)]
final readonly class StartFreshSessionHandler extends CommandHandler
{
    public function __construct(
        private TurnLock $turns,
        private DriverRunStore $runs,
        private ProcessReader $processes,
    ) {}

    /**
     * Forgets the session, refused while a turn of the agent runs.
     *
     * @param  StartFreshSessionCommand  $command
     * @param  Actor  $agent
     * @param  SessionVersionData  $data
     *
     * @throws DriverStartRefused
     */
    public function handle(StartFreshSessionCommand $command, Actor $agent, SessionVersionData $data): void
    {
        $isTurnFree = ! $this->turns->isTaken($command->agentId);
        $session = AgentSession::query()->findOrFail($command->sessionId);

        $hasOpenRun = $this->runs->exists(DriverRunFilters::byActors($command->agentId)->open());
        $processes = $this->processes->runningInBackgroundOf($command->agentId);
        $activity = new AgentActivity($isTurnFree, $hasOpenRun, count($processes));

        $session->forgetFor($agent, $data, $activity);
    }
}
