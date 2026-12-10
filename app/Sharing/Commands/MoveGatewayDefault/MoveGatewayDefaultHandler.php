<?php

declare(strict_types=1);

namespace App\Sharing\Commands\MoveGatewayDefault;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Exceptions\GatewayNotSetUp;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareGatewayRegistry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Refuses a gateway that is not set up, leaves a default as it is, and otherwise takes the default from every other
 * revision and gives it to this one.
 */
final readonly class MoveGatewayDefaultHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $previousDefaults
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(ShareGatewayConfigurationResolver::ENABLED)]
        private ShareGatewayConfigurationResolver $configuration,

        #[Many, Lock, Scoped(ShareGatewayConfigurationResolver::DEFAULT_OTHER_THAN)]
        private ShareGatewayConfigurationResolver $previousDefaults,

        // ----------[ Dependencies ]----------

        private ShareGatewayRegistry $gateways,

    ) {}

    public function handle(MoveGatewayDefaultCommand $command): void
    {
        $configuration = $this->configuration->resolve();

        $this->assertSetUp($configuration);

        if ($configuration->is_default) {
            return;
        }

        foreach ($this->previousDefaults->resolve() as $previousDefault) {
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
