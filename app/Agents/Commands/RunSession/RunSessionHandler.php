<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Agents\AgentRunService;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Projects\Exceptions\ModelMissing;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Support\Docker\Contracts\DockerService as Docker;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Starts the reserved turn's container once: a container already under the turn's name, left by an earlier try, is
 * taken as the attempt instead of starting another, so a prompt is never sent twice.
 */
final readonly class RunSessionHandler implements CommandHandler
{
    public function __construct(private AgentRunService $runs, private Docker $docker, private Dispatcher $jobs) {}

    public function handle(RunSessionCommand $command): void
    {
        $turn = SessionTurn::findOfRequest($command->turnId)
            ?? throw ModelMissing::for(SessionTurn::class, $command->turnId);

        if ($turn->status !== SessionTurnStatus::Reserved) {
            return;
        }

        $session = AgentSession::findById($turn->session_id);

        if (ProfileRevisionRetirement::isRetired($session->profile_key, $session->profile_revision)) {
            throw ProfileRefused::retiredRevision();
        }

        $container = $this->docker->findNamed($turn->container_name) ?? $this->runs->run($session, $turn);
        $turn->run($container->id);
        $session->runIn($container->id);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }
}
