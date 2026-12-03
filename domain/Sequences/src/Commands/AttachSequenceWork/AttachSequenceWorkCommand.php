<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AttachSequenceWork;

use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;
use App\States\Data\StackTarget;

/**
 * Puts a started sequence run on the following agent's stack; only the start runs it.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
final readonly class AttachSequenceWorkCommand extends Command
{
    public function __construct(public string $runId, public StackTarget $target) {}
}
