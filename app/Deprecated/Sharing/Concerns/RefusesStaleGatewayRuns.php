<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Concerns;

use App\Deprecated\Sharing\Exceptions\GatewayRunStale;
use App\Deprecated\Sharing\Models\ShareInstallation;

/**
 * Refuses a gateway report from a run the installation no longer has.
 *
 * @deprecated
 */
trait RefusesStaleGatewayRuns
{
    /**
     * @throws GatewayRunStale
     */
    private function assertCurrentGatewayRun(ShareInstallation $installation, string $runId): void
    {
        if (! $installation->isCurrentRun($runId)) {
            throw GatewayRunStale::for($runId);
        }
    }
}
