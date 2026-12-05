<?php

declare(strict_types=1);

namespace Domain\Reporting\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A reporter run ended with the report its agent filed.
 */
final readonly class ReporterRunFiled implements ReporterRunEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $runId,
        public string $reportId,
    ) {}
}
