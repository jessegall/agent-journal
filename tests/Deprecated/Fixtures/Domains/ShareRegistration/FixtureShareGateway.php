<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ShareRegistration;

use App\Deprecated\Sharing\Contracts\ShareGateway;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewaySetupValidator;

/**
 * A gateway that is always ready and healthy and opens an endpoint on its configured origin.
 */
final class FixtureShareGateway implements ShareGateway
{
    public function setupValidation(GatewayConfiguration $configuration): GatewaySetupValidator
    {
        return GatewaySetupValidator::passed();
    }

    public function open(GatewayOperation $operation): GatewayEndpoint
    {
        return new GatewayEndpoint(
            $operation->runId,
            $operation->endpointVersion,
            $operation->settings()->publicOrigin,
            'fixture-gateway',
        );
    }

    public function health(GatewayEndpoint $endpoint): GatewayHealth
    {
        return GatewayHealth::healthy();
    }

    public function close(GatewayEndpoint $endpoint): void {}
}
