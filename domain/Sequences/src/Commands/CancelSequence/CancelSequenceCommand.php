<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\CancelSequence;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Sequences\Policies\SequenceRunPolicy;

/**
 * Cancels a run, leaving its steps undone.
 *
 * @extends Command<null>
 */
#[Authorize(SequenceRunPolicy::class, AccessType::Edit)]
final readonly class CancelSequenceCommand extends Command
{
    public function __construct(
        public string $sequenceRunId,
    ) {}
}
