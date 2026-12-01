<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Exceptions\StackTargetRefused;
use App\Models\Agents\AgentSession;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\SequenceRun;

/**
 * Resolves the session after every middleware, then starts the run for it under the run's row lock.
 */
final readonly class StartSequenceHandler extends SequenceCommandHandler
{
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
    }
}
