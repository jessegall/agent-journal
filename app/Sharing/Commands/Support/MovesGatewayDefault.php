<?php

declare(strict_types=1);

namespace App\Sharing\Commands\Support;

use App\Sharing\Exceptions\GatewayNotSetUp;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareGatewayRegistry;
use Illuminate\Support\Collection;

/**
 * Moves the sharing default to a gateway configuration that is set up; a configuration that is the default already
 * changes nothing.
 */
trait MovesGatewayDefault
{
    /**
     * @param  Collection<int, ShareGatewayConfiguration>  $previousDefaults
     *
     * @throws GatewayNotSetUp
     */
    private function moveDefault(
        ShareGatewayRegistry $gateways,
        ShareGatewayConfiguration $configuration,
        Collection $previousDefaults,
    ): void {
        $setupValidation = $gateways->setupValidationOf($configuration->gateway_key, $configuration->to_configuration);

        if (! $setupValidation->isComplete()) {
            throw GatewayNotSetUp::forDefault($configuration->gateway_key, $setupValidation->problems);
        }

        if ($this->isDefaultGateway($configuration)) {
            return;
        }

        foreach ($previousDefaults as $previousDefault) {
            $previousDefault->loseDefault();
        }

        $configuration->makeDefault();
    }

    private function isDefaultGateway(ShareGatewayConfiguration $configuration): bool
    {
        return (bool) ($configuration->is_default);
    }
}
