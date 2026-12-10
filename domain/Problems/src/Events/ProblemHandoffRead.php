<?php

declare(strict_types=1);

namespace Domain\Problems\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Problems\Concerns\ChangesProblemList;

/**
 * An agent read the message a problem was handed off in, so the owner's console shows the handoff as read.
 *
 * @deprecated
 */
final readonly class ProblemHandoffRead implements ClientUpdate, ListSubjectFact, ProblemEvent
{
    use ChangesProblemList;
}
