<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\SystemLog\Models\SystemLogEntry;

/**
 * Decides who may read the system log.
 */
final readonly class SystemLogEntryPolicy
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Whether the actor may read an entry.
     */
    public function view(Actor $actor, SystemLogEntry $entry): bool
    {
        return $this->access($actor);
    }

    /**
     * Whether the actor may read the system log.
     */
    public function access(Actor $actor): bool
    {
        return $this->owners->standBehind($actor);
    }
}
