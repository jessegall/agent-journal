<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Contracts;

use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewaySetupValidator;

/**
 * A tunnel program that makes the sharing listener reachable on a fixed public origin, registered under a key such
 * as tunler. The supervisor calls it outside every bus command and database transaction.
 *
 * @deprecated
 */
interface ShareGateway
{
    /**
     * Whether the gateway is set up well enough to open endpoints, and what is missing when it is not.
     */
    public function setupValidation(GatewayConfiguration $configuration): GatewaySetupValidator;

    /**
     * Brings up an endpoint for the operation, and gives its address.
     */
    public function open(GatewayOperation $operation): GatewayEndpoint;

    /**
     * Whether the endpoint is up and answering.
     */
    public function health(GatewayEndpoint $endpoint): GatewayHealth;

    /**
     * Takes the endpoint down, so nothing is shared through it any more.
     */
    public function close(GatewayEndpoint $endpoint): void;
}
