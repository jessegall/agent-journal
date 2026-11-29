<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Sharing\Contracts\GatewayDemand;

/**
 * Every kind of use that keeps a gateway open, registered by the parts that open gateways, asked together before a
 * gateway closes.
 */
final class GatewayDemands
{
    /**
     * @var list<GatewayDemand>
     */
    private array $demands = [];

    public function register(GatewayDemand $demand): void
    {
        $this->demands[] = $demand;
    }

    public function isNeeded(string $configurationId): bool
    {
        foreach ($this->demands as $demand) {
            if ($demand->needs($configurationId)) {
                return true;
            }
        }

        return false;
    }
}
