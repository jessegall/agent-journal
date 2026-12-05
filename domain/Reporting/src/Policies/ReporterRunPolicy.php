<?php

declare(strict_types=1);

namespace Domain\Reporting\Policies;

use App\Access\Contracts\Policy;
use Domain\Reporting\Models\ReporterRun;

final readonly class ReporterRunPolicy implements Policy
{
    public static function model(): string
    {
        return ReporterRun::class;
    }
}
