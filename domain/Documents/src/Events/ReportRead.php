<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use Domain\Core\Agents\Contracts\ReportReadEvent;

/**
 * An agent was given lines of the newest text of a report that was handed in.
 */
final readonly class ReportRead implements ReportReadEvent
{
    public function __construct(
        public string $reportId,
        public string $readerId,
        public int $fromLine,
        public int $toLine,
    ) {}
}
