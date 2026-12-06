<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\Command;
use App\Resolvers\Agents\AgentSessionResolver;
use App\States\Data\StackTarget;
use App\States\Exceptions\StackTargetRefused;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Domain\Sequences\Support\SequenceScriptRunner;
use Generator;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Resolves the session after every middleware, then starts the run for it under the run's row lock and puts it on
 * the agent's stack in the same transaction.
 */
final readonly class StartSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  AgentSessionResolver<mixed> & OptionResolver<AgentSession>  $agentSession
     */
    public function __construct(
        private Dispatcher $events,
        private SequenceScriptRunner $scripts,
        #[Resolver]
        private SequenceRunResolver $sequenceRunResolver,
        #[Scoped([new IdScope(new EntryValue('command.sessionId'))])]
        private AgentSessionResolver&OptionResolver $agentSession,
    ) {}

    /**
     * @return Generator<int, Command<mixed>, mixed, void>
     *
     * @throws StackTargetRefused
     */
    public function handle(StartSequenceCommand $command): Generator
    {
        $target = $this->target($command);
        $sequenceRun = $this->sequenceRunResolver->lockedById($command->sequenceRunId)->resolve();
        $sequenceRun->startFor($target->actorReference(), $target->sessionId);

        yield from $this->scripts->runCurrentStep($sequenceRun);

        if ($sequenceRun->status->needsWork()) {
            $this->events->dispatch(new SequenceWorkAccepted($target, $sequenceRun->id));
        }
    }

    private function target(StartSequenceCommand $command): StackTarget
    {
        $found = $this->agentSession->resolve();
        $active = $found->filter(static fn (AgentSession $session) => $session->isActive());
        $refused = StackTargetRefused::forTarget("session {$command->sessionId}");
        $session = $active->getOrThrow($refused);

        return $session->target;
    }
}
