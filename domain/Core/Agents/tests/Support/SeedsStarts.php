<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\StartStep;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Seeds agents that start for a chat with a user.
 */
trait SeedsStarts
{
    /**
     * An agent whose first start for a new chat with the user is at the step.
     */
    protected function agentStartingAt(StartStep $step, Actor $user): AgentResource
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user, $agent]);

        $this->startFor($agent, $inbox->id, StartObservation::running([$step], StartCause::First));

        return $agent;
    }

    /**
     * Records what was seen of the agent's start for the inbox.
     */
    protected function startFor(Actor $agent, string $inboxId, StartObservation $observation): void
    {
        $this->dispatch(new RecordAgentStartCommand($agent->actorId(), $inboxId, $observation));
    }

    /**
     * The newest start of the agent.
     */
    protected function startOf(Actor $agent): AgentStart
    {
        return AgentStart::query()->forActor($agent)->sole();
    }
}
