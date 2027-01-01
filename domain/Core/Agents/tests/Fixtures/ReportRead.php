<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Fixtures;

use Domain\Core\Agents\Contracts\ReportReadEvent;

/**
 * Lines of the report that an agent was given.
 */
final readonly class ReportRead implements ReportReadEvent
{
    public string $reportId;

    public function __construct(public string $readerId, public int $fromLine, public int $toLine)
    {
        $this->reportId = 'report';
    }
}
