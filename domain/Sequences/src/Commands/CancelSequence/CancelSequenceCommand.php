<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\CancelSequence;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Sequences\Policies\SequenceRunPolicy;
use Domain\Sequences\SequenceCommand;

/**
 * Cancels a run, leaving its steps undone.
 *
 * @extends SequenceCommand<null>
 */
#[Authorize(SequenceRunPolicy::class, AccessType::Update)]
final readonly class CancelSequenceCommand extends SequenceCommand
{
    public function __construct(
        public string $sequenceRunId,
    ) {}
}
