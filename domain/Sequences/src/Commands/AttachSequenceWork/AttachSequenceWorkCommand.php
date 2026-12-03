<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AttachSequenceWork;

use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Command;
use App\States\Data\StackTarget;

/**
 * Puts a started sequence run on the following agent's stack; only the start runs it.
 *
 * The run's current follower is read without locking the run before work is attached to a stack.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
final readonly class AttachSequenceWorkCommand extends Command
{
    public function __construct(public string $runId, public StackTarget $target) {}
}
