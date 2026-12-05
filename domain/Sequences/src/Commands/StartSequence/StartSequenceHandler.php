<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Agents\Models\AgentSession;
use App\States\Exceptions\StackTargetRefused;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Events\SequenceWorkAccepted;
use Domain\Sequences\Models\SequenceRun;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Resolves the session after every middleware, then starts the run for it under the run's row lock and puts it on
 * the agent's stack in the same transaction.
 */
final readonly class StartSequenceHandler extends SequenceCommandHandler
{
    public function __construct(private Dispatcher $events) {}

    /**
     * @throws StackTargetRefused
     */
    public function handle(StartSequenceCommand $command): void
    {
        $session = AgentSession::query()->find($command->sessionId);

        if ($session === null || ! $session->isActive()) {
            throw StackTargetRefused::forTarget("session {$command->sessionId}");
        }

        $target = $session->target;

        $sequenceRun = SequenceRun::findLockedById($command->sequenceRunId);
        $sequenceRun->startFor($target->actorReference(), $target->sessionId);
        $this->events->dispatch(new SequenceWorkAccepted($target, $sequenceRun->id));
    }
}
