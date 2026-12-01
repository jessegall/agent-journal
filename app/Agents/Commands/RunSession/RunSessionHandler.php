<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Agents\AgentRunService;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Jobs\WatchTurn;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Models\Agents\AgentSession;
use App\Models\Profiles\ProfileRevisionRetirement;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class RunSessionHandler implements CommandHandler
{
    public function __construct(private AgentRunService $runs, private Docker $docker, private Dispatcher $jobs) {}

    public function handle(RunSessionCommand $command): void
    {
        $session = AgentSession::findLiveOf($command->agentId);

        if ($session === null || $this->isRunning($session)) {
            return;
        }

        if (ProfileRevisionRetirement::isRetired($session->profile_key, $session->profile_revision)) {
            throw ProfileRefused::retiredRevision();
        }

        $this->runs->run($session, $command->prompt);
        $this->jobs->dispatch(new WatchTurn($session->id));
    }

    private function isRunning(AgentSession $session): bool
    {
        return $session->container_id !== null && $this->docker->isRunning($session->container_id);
    }
}
