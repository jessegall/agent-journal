<?php

declare(strict_types=1);

namespace App\Sharing\Commands\Support;

use App\Sharing\Exceptions\GatewayNotSetUp;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareGatewayRegistry;
use Illuminate\Support\Collection;

/**
 * Moves the sharing default to a gateway configuration that is set up, for a handler that holds the gateway registry
 * as $gateways; a configuration that is the default already changes nothing.
 *
 * @property-read ShareGatewayRegistry $gateways
 */
trait MovesGatewayDefault
{
    /**
     * @param  Collection<int, ShareGatewayConfiguration>  $previousDefaults
     *
     * @throws GatewayNotSetUp
     */
    private function moveDefault(ShareGatewayConfiguration $configuration, Collection $previousDefaults): void
    {
        $setupCheck = $this->gateways->setupCheckOf($configuration);

        if (! $setupCheck->isComplete()) {
            throw GatewayNotSetUp::forDefault($configuration->gateway_key, $setupCheck->problems);
        }

        if ($this->isDefaultGateway($configuration)) {
            return;
        }

        foreach ($previousDefaults as $previousDefault) {
            $previousDefault->loseDefault();
        }

        $configuration->makeDefault();
    }

    private function isDefaultGateway(\App\Sharing\Models\ShareGatewayConfiguration $configuration): bool
    {
        return (bool) ($configuration->is_default);
    }
}
