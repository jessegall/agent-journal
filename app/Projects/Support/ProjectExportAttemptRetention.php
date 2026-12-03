<?php

declare(strict_types=1);

namespace App\Projects\Support;

use App\Projects\Models\ProjectExportAttempt;
use Carbon\CarbonImmutable;

/**
 * Removes every request to add a folder once its ten minutes have passed, so nothing of its code stays behind, not
 * even its digest.
 */
final readonly class ProjectExportAttemptRetention
{
    public function prune(CarbonImmutable $now): void
    {
        ProjectExportAttempt::query()->acrossActors()->expiredAt($now)->delete();
    }
}
