<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\CancelSequence;

use Domain\Sequences\SequenceCommand;

/**
 * Cancels a run, leaving its steps undone.
 *
 * @extends SequenceCommand<null>
 *
 * @deprecated
 */
final readonly class CancelSequenceCommand extends SequenceCommand
{
    public function __construct(
        public string $sequenceRunId,
    ) {}
}
