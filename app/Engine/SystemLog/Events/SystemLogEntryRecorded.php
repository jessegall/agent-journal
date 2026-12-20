<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Events;

/**
 * Something was logged, for the first time or again.
 */
final readonly class SystemLogEntryRecorded implements SystemLogEvent
{
    public function __construct(public string $entryId) {}
}
