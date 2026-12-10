<?php

declare(strict_types=1);

namespace Domain\Reporting\Support;

use Carbon\CarbonImmutable;

/**
 * The stretch of time a run reports on: from where the last report ended until now.
 *
 * @deprecated
 */
final readonly class ReporterWindow
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $until) {}
}
