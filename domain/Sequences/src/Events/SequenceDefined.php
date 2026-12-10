<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Sequences\Concerns\ChangesSequenceList;

/**
 * A sequence was stored with its name, summary and steps.
 *
 * @deprecated
 */
final readonly class SequenceDefined implements ClientUpdate, ListSubjectFact, SequenceEvent
{
    use ChangesSequenceList;

    public function __construct(public string $sequenceId) {}
}
