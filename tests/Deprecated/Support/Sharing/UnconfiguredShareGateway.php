<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Sharing;

use App\Sharing\Contracts\ShareGateway;
use App\Sharing\Support\Gateways\GatewayConfiguration;
use App\Sharing\Support\Gateways\GatewayEndpoint;
use App\Sharing\Support\Gateways\GatewayHealth;
use App\Sharing\Support\Gateways\GatewayOperation;
use App\Sharing\Support\Gateways\GatewaySetupValidator;

/**
 * A gateway that is never ready, for the rule that only a ready gateway becomes the default.
 */
final class UnconfiguredShareGateway implements ShareGateway
{
    public const string KEY = 'unconfigured';

    public function setupValidation(GatewayConfiguration $configuration): GatewaySetupValidator
    {
        return new GatewaySetupValidator(['The journal is not logged in to this provider.']);
    }

    public function open(GatewayOperation $operation): GatewayEndpoint
    {
        return new GatewayEndpoint(
            $operation->runId,
            $operation->endpointVersion,
            $operation->settings()->publicOrigin,
            self::KEY,
        );
    }

    public function health(GatewayEndpoint $endpoint): GatewayHealth
    {
        return GatewayHealth::healthy();
    }

    public function close(GatewayEndpoint $endpoint): void {}
}
