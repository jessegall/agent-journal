<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Models\Sharing\Share;
use App\Sharing\Contracts\GatewayDemand;

/**
 * A share keeps its gateway open while it is live.
 */
final readonly class LiveShareDemand implements GatewayDemand
{
    public function needs(string $configurationId): bool
    {
        return Share::hasAnyLiveOn($configurationId);
    }
}
