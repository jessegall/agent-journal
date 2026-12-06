<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\States\Exceptions\StackTargetRefused;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Resolves the session after every middleware, then starts the run for it under the run's row lock and puts it on
 * the agent's stack in the same transaction.
 */
final readonly class StartSequenceHandler extends SequenceCommandHandler
{
    public function __construct(
        private Dispatcher $events,
        #[Resolver]
        private SequenceRunResolver $sequenceRunResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
    ) {}

    /**
     * @throws StackTargetRefused
     */
    public function handle(StartSequenceCommand $command): void
    {
        $found = $this->agentSessionResolver->optionalById($command->sessionId)->resolve();
        $active = $found->filter(static fn (AgentSession $session) => $session->isActive());
        $refused = StackTargetRefused::forTarget("session {$command->sessionId}");
        $session = $active->getOrThrow($refused);

        $target = $session->target;

        $sequenceRun = $this->sequenceRunResolver->lockedById($command->sequenceRunId)->resolve();
        $sequenceRun->startFor($target->actorReference(), $target->sessionId);
        $this->events->dispatch(new SequenceWorkAccepted($target, $sequenceRun->id));
    }
}
