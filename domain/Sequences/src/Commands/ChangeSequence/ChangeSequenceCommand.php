<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Support\Command;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\Values\SequenceStep;

/**
 * Replaces a stored sequence's name and steps, refused when it changed since the version the editor opened.
 *
 * @extends Command<null>
 */
#[Authorize(SequencePolicy::class, AccessType::Edit)]
final readonly class ChangeSequenceCommand extends Command
{
    /**
     * @param  list<SequenceStep>  $steps
     */
    public function __construct(
        public string $sequenceId,
        public int $openedVersion,
        public string $name,
        public array $steps,
    ) {}
}
