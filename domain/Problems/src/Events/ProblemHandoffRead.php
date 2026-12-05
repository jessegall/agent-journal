<?php

declare(strict_types=1);

namespace Domain\Problems\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * An agent read the message a problem was handed off in, so the owner's console shows the handoff as read.
 */
final readonly class ProblemHandoffRead implements ClientUpdate, ProblemEvent
{
    use DefersUntilCommit;
}
