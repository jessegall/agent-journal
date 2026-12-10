<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Contracts\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * An event after which the rules a project classifies with are not what its unfinished runs were admitted under.
 *
 * @deprecated
 */
interface ActiveRuleChange extends Event
{
    /**
     * The id of the project whose active rules changed.
     */
    public string $projectId { get; }

    /**
     * The stable reason an unfinished run of the project is refused with, and how to go on.
     */
    public function staleReason(): string;
}
