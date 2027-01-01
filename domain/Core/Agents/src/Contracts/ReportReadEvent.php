<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent was given lines of the newest text of a report.
 */
interface ReportReadEvent extends BusMessage
{
    /**
     * The id of the report.
     */
    public string $reportId { get; }

    /**
     * The actor who was given the lines.
     */
    public string $readerId { get; }

    /**
     * The first line given.
     */
    public int $fromLine { get; }

    /**
     * The last line given.
     */
    public int $toLine { get; }
}
