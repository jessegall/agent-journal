<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequence;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use Domain\Sequences\Policies\SequenceRunPolicy;
use Domain\Sequences\SequenceCommand;

/**
 * Starts an existing sequence run for the agent of a session; the start and its state commit together. The target
 * session's liveness and the run's follower are read without locking the session row.
 *
 * @extends SequenceCommand<null>
 */
#[NeedsOneSnapshot]
#[HandledBy(StartSequenceHandler::class)]
#[Authorize(SequenceRunPolicy::class, AccessType::Create)]
final readonly class StartSequenceCommand extends SequenceCommand
{
    public function __construct(
        public string $sequenceRunId,
        public string $sessionId,
    ) {}
}
