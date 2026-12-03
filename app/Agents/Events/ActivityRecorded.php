<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * An agent's activity was recorded, so open Activity windows read their feed again.
 */
final readonly class ActivityRecorded implements AgentActivityUpdate, AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $entryId) {}
}
