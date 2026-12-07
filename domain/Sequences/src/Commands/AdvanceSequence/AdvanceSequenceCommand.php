<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\AdvanceSequence;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Sequences\Policies\SequenceRunPolicy;
use Domain\Sequences\SequenceCommand;

/**
 * Ends the step a run is on and moves it to the next, or finishes the run after its last step.
 *
 * @extends SequenceCommand<null>
 */
#[HandledBy(AdvanceSequenceHandler::class)]
#[Authorize(SequenceRunPolicy::class, AccessType::Edit)]
final readonly class AdvanceSequenceCommand extends SequenceCommand
{
    public function __construct(
        public string $sequenceRunId,
    ) {}
}
