<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use Domain\Sequences\SequenceCommand;

/**
 * Ends the step a run is on and moves it to the next, or finishes the run after its last step.
 *
 * @extends SequenceCommand<null>
 *
 * @deprecated
 */
final readonly class AdvanceSequenceCommand extends SequenceCommand
{
    public function __construct(
        public string $sequenceRunId,
    ) {}
}
