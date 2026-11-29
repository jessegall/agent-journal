<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Models\Connections\CallbackLease;
use App\Sharing\Contracts\GatewayDemand;
use Carbon\CarbonImmutable;

/**
 * A Connect attempt keeps the callback gateway open while its lease is live.
 */
final readonly class CallbackLeaseDemand implements GatewayDemand
{
    public function needs(string $configurationId): bool
    {
        return CallbackLease::hasLiveOf($configurationId, CarbonImmutable::now());
    }
}
