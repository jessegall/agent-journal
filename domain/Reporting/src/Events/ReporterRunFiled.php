<?php

declare(strict_types=1);

namespace Domain\Reporting\Events;

/**
 * A reporter run ended with the report its agent filed.
 *
 * @deprecated
 */
final readonly class ReporterRunFiled implements ReporterRunEvent
{
    public function __construct(
        public string $runId,
        public string $reportId,
    ) {}
}
