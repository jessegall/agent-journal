<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Support\ScriptMomentExecution;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Concerns\RunsSequenceSteps;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Generator;
use PhpOption\Option;

/**
 * Resolves the session after every middleware, then starts the run for it under the run's row lock and puts it on
 * the agent's stack in the same transaction.
 *
 * @deprecated
 */
final readonly class StartSequenceHandler extends SequenceCommandHandler
{
    use InteractsWithBus;
    use RunsSequenceSteps;

    /**
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  SequenceRunResolver<SequenceRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private AgentSessionResolver $session,

        #[Lock]
        private SequenceRunResolver $run,

        // ----------[ Dependencies ]----------

        private ScriptCompilation $compiler,
        private ScriptMomentExecution $execution,

    ) {}

    /**
     * @return Generator<int, Command<mixed>|SequenceWorkAccepted, mixed, void>
     *
     * @throws StackTargetRefused
     */
    public function handle(StartSequenceCommand $command): Generator
    {
        $target = $this->target($command);

        $sequenceRun = $this->run->followedByOrUnassigned($command->actor())->byId($command->sequenceRunId)->resolve();

        $sequenceRun->startFor($target->actorReference(), $target->sessionId);

        yield from $this->runCurrentStep($sequenceRun);

        if ($sequenceRun->status->needsWork()) {
            yield new SequenceWorkAccepted($target, $sequenceRun->id);
        }
    }

    private function target(StartSequenceCommand $command): StackTarget
    {
        $found = $this->session->byId($command->sessionId)->resolve();
        $active = $found->filter(static fn (AgentSession $session) => $session->isActive());
        $refused = StackTargetRefused::forTarget("session {$command->sessionId}");
        $session = $active->getOrThrow($refused);

        return $session->target;
    }
}
