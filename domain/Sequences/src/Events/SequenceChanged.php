<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A stored sequence's name, summary or steps changed; its version went up by one.
 */
final readonly class SequenceChanged implements SequenceEvent
{
    use DefersUntilCommit;

    public function __construct(public string $sequenceId) {}
}
