<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\States\Exceptions\StackTargetRefused;
use Domain\Sequences\Commands\AttachSequenceWork\AttachSequenceWorkCommand;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\SequenceRun;
use Generator;

/**
 * Resolves the session after every middleware, then starts the run for it under the run's row lock and puts it on
 * the agent's stack in the same transaction.
 */
#[AtomicChildren('The work frame belongs to the run start.')]
final readonly class StartSequenceHandler extends SequenceCommandHandler
{
    /**
     * @return Generator<int, AttachSequenceWorkCommand, null, null>
     *
     * @throws StackTargetRefused
     */
    public function handle(StartSequenceCommand $command): Generator
    {
        $session = AgentSession::query()->find($command->sessionId);

        if ($session === null || ! $session->isActive()) {
            throw StackTargetRefused::forTarget("session {$command->sessionId}");
        }

        $target = $session->target;

        $sequenceRun = SequenceRun::findLockedById($command->sequenceRunId);
        $sequenceRun->startFor($target->actorReference(), $target->sessionId);

        yield new AttachSequenceWorkCommand($sequenceRun->id, $target);

        return null;
    }
}
