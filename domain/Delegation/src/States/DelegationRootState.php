<?php

declare(strict_types=1);

namespace Domain\Delegation\States;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Core\Agents\AgentActorType;
use Domain\Delegation\Jobs\RequestChildStart;
use Generator;

/**
 * Holds the separate child agent requests the journal gives an agent.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
#[State(AgentActorType::class, 'delegation.root', isRoot: true)]
final class DelegationRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly AutomationApi $automations,
    ) {}

    /**
     * Adds the request to the chosen parent's stack while the run still waits.
     *
     * @param  RequestChildStart  $event
     * @return Generator<int, StartChildState>
     */
    #[ForActor('actorId')]
    public function onRequestChildStart(RequestChildStart $event): Generator
    {
        if (! $this->automations->exists(AutomationFilters::waitingOnRun($event->requestId, $event->version))) {
            return;
        }

        yield $this->states->build(StartChildState::class, [
            'requestId' => $event->requestId,
            'inboxId' => $event->inboxId,
            'version' => $event->version,
        ], $this->actorId);
    }
}
