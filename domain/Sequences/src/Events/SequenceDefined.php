<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A sequence was stored with its name, summary and steps.
 */
final readonly class SequenceDefined implements SequenceEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sequenceId) {}
}
