<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;

/**
 * The run whose stop is reported for a child agent.
 */
final class StoppedReportData extends JournalData
{
    public function __construct(public readonly string $runId) {}
}
