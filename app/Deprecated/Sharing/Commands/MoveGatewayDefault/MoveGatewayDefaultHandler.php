<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\MoveGatewayDefault;

use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Exceptions\GatewayNotSetUp;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;
use App\Deprecated\Sharing\Commands\MoveGatewayDefault\MoveGatewayDefaultCommand;

/**
 * Refuses a gateway that is not set up, leaves a default as it is, and otherwise takes the default from every other
 * revision and gives it to this one.
 *
 * @deprecated
 */
final readonly class MoveGatewayDefaultHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $previousDefaults
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShareGatewayConfigurationResolver $configuration,

        #[Many, Lock]
        private ShareGatewayConfigurationResolver $previousDefaults,

        // ----------[ Dependencies ]----------

        private ShareGatewayRegistry $gateways,

    ) {}

    public function handle(MoveGatewayDefaultCommand $command): void
    {
        $configuration = $this->configuration->enabled()->byId($command->configurationId)->resolve();

        $this->assertSetUp($configuration);

        if ($configuration->is_default) {
            return;
        }

        foreach ($this->previousDefaults->defaultOtherThan($command->configurationId)->resolve() as $previousDefault) {
            $previousDefault->loseDefault();
        }

        $configuration->makeDefault();
    }

    /**
     * @throws GatewayNotSetUp
     */
    private function assertSetUp(ShareGatewayConfiguration $configuration): void
    {
        $gatewayKey = $configuration->gateway_key;
        $setupValidation = $this->gateways->setupValidationOf($gatewayKey, $configuration->to_configuration);

        if (! $setupValidation->isComplete()) {
            throw GatewayNotSetUp::forDefault($gatewayKey, $setupValidation->problems);
        }
    }
}
