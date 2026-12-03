<?php

declare(strict_types=1);

namespace App\Agents\Commands\RunSession;

use App\Agents\AgentRunService;
use App\Agents\Exceptions\ProfileRefused;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Docker\Dtos\Container;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerService;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Projects\Exceptions\ModelMissing;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Starts the reserved turn's container once: a container of this turn already under its name, left by an earlier try,
 * is taken as the attempt instead of starting another (started now when it was only made), so a prompt is never sent
 * twice; a container of anything else under that name is never adopted, started or removed.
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

        $container = $this->containerOf($session, $turn);
        $turn->run($container->id);
        $session->runIn($container->id);
        $this->jobs->dispatch(new WatchTurn($turn->id));
    }

    /**
     * The turn's container: the one an earlier try left under its name, else a new one.
     *
     * @throws StartRefused when the container under the turn's name belongs to something else
     */
    private function containerOf(AgentSession $session, SessionTurn $turn): Container
    {
        $found = $this->docker->inspectNamed($turn->container_name);

        if ($found === null) {
            return $this->runs->run($session, $turn);
        }

        return $this->adopted($found, $session, $turn);
    }

    /**
     * @throws StartRefused when the container under the turn's name belongs to something else
     */
    private function adopted(ContainerInspection $found, AgentSession $session, SessionTurn $turn): Container
    {
        if (! $found->hasLabel(AgentContainerService::TURN_LABEL, $turn->id)) {
            throw StartRefused::foreignContainer($turn->container_name);
        }

        if (! $found->isAsStarted()) {
            return $this->replaced($found, $session, $turn);
        }

        if ($found->state->isCreatedOnly()) {
            $this->docker->startCreated($found->id);
        }

        $containerName = $turn->asResource()->containerName;

        return new Container($found->id, $containerName);
    }

    /**
     * A container of this turn that is no longer what it was asked to be: one never started is removed and made
     * again, so no prompt went out; one that ran is stopped and the turn refused, never adopted.
     *
     * @throws StartRefused when the changed container had started
     */
    private function replaced(ContainerInspection $found, AgentSession $session, SessionTurn $turn): Container
    {
        if (! $found->state->isCreatedOnly()) {
            $this->docker->stopContainer($found->id);

            throw StartRefused::changedContainer($turn->container_name);
        }

        $this->docker->removeContainer($found->id);

        return $this->runs->run($session, $turn);
    }
}
