<?php

declare(strict_types=1);

namespace Domain\Delegation\States;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Events\AgentReturned;
use Domain\Core\Agents\Events\WorkProgressReported;
use Domain\Delegation\Contracts\ChildStartStateSource;
use Domain\Delegation\Jobs\RequestChildStart;
use Domain\Delegation\Mcp\Tools\DispatchAgentTool;
use Domain\Delegation\Mcp\Tools\DispatchManyAgentsTool;
use Generator;

/**
 * Holds the separate child agent requests the journal gives an agent, and follows the child agents it has.
 */
#[State(AgentActorType::class, 'delegation.root', isRoot: true)]
final class DelegationRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly Journal $journal,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Follows the stopped child agents of an agent once it dispatched one, after the call, which then pays nothing for
     * it.
     *
     * @param  HookCall  $call
     * @return Generator<int, ActorState>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($call->toolName->filter(self::dispatches(...))->isDefined()) {
            yield $this->stoppedAgents();
        }
    }

    // ----------[ Events ]----------

    /**
     * Adds the request to the chosen parent's stack while the run still waits.
     *
     * @param  RequestChildStart  $event
     * @return Generator<int, ActorState>
     */
    #[ForActor('actorId')]
    public function onRequestChildStart(RequestChildStart $event): Generator
    {
        $values = [
            'requestId' => $event->requestId,
            'inboxId' => $event->inboxId,
            'version' => $event->version,
        ];

        foreach ($this->journal->extensions()->implementing(ChildStartStateSource::class)->make() as $source) {
            foreach ($source->stateFor($event) as $state) {
                yield $this->states->build($state, $values, $this->actorId);
            }
        }
    }

    /**
     * Follows them again once a child agent that was taken out of the lists works again.
     *
     * @param  AgentReturned  $event
     * @return Generator<int, ActorState>
     */
    #[ForActor('parentActorId')]
    public function onAgentReturned(AgentReturned $event): Generator
    {
        if ($this->isThisAgent($event->parentActorId)) {
            yield $this->stoppedAgents();
        }
    }

    /**
     * Follows them once a child agent given work earlier stopped or fell silent.
     *
     * @param  WorkProgressReported  $event
     * @return Generator<int, ActorState>
     */
    #[ForActor('parentActorId')]
    public function onWorkProgressReported(WorkProgressReported $event): Generator
    {
        if ($event->parentActorId === $this->actorId) {
            yield $this->stoppedAgents();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The state that names the stopped child agents of the agent.
     */
    private function stoppedAgents(): ActorState
    {
        return $this->states->build(StoppedAgentsState::class, [], $this->actorId);
    }

    /**
     * Whether the tool of this name dispatches child agents.
     */
    private static function dispatches(string $toolName): bool
    {
        $names = [DispatchAgentTool::NAME, DispatchManyAgentsTool::NAME];

        return JournalTool::isNamed($toolName) && in_array(JournalTool::nameOf($toolName), $names, true);
    }

    /**
     * Whether the actor named is this agent.
     *
     * @param  Option<string>  $actorId
     * @return bool
     */
    private function isThisAgent(Option $actorId = new None()): bool
    {
        return $actorId->isSameAs(new Some($this->actorId));
    }
}
