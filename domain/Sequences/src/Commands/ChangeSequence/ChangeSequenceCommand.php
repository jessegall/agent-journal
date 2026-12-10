<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\SequenceCommand;

/**
 * Replaces a stored sequence's name and steps, refused when it changed since the version the editor opened.
 *
 * @extends SequenceCommand<null>
 *
 * @deprecated
 */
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
