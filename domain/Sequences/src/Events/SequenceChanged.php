<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Sequences\Concerns\ChangesSequenceList;

/**
 * A stored sequence's name, summary or steps changed; its version went up by one.
 *
 * @deprecated
 */
final readonly class SequenceChanged implements ClientUpdate, ListSubjectFact, SequenceEvent
{
    use ChangesSequenceList;

    public function __construct(public string $sequenceId) {}
}
