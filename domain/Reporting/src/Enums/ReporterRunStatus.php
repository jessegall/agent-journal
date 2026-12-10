<?php

declare(strict_types=1);

namespace Domain\Reporting\Enums;

/**
 * Where a reporter run stands: its agent is reading and writing, or it filed its report.
 *
 * @deprecated
 */
enum ReporterRunStatus: string
{
    case Running = 'running';
    case Filed = 'filed';
}
