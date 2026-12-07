<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\SequenceCommand;

/**
 * Replaces a stored sequence's name and steps, refused when it changed since the version the editor opened.
 *
 * @extends SequenceCommand<null>
 */
#[HandledBy(ChangeSequenceHandler::class)]
#[Authorize(SequencePolicy::class, AccessType::Edit)]
final readonly class ChangeSequenceCommand extends SequenceCommand
{
    /**
     * @param  list<SequenceStepData>  $steps
     */
    public function __construct(
        public string $sequenceId,
        public int $openedVersion,
        public string $name,
        public array $steps,
    ) {}
}
