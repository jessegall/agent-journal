<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SetDefaultShareGateway;

use App\Access\Contracts\SharePolicy;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Exceptions\GatewayNotSetUp;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareInstallation;
use App\Sharing\Support\ShareGatewayRegistry;
use App\Support\Resolver\Attributes\Locked;

/**
 * Under the installation lock, asks the gateway whether it is ready, a read only, then moves the default to the
 * revision; a revision that is the default already changes nothing.
 */
final readonly class SetDefaultShareGatewayHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private SharePolicy $policy,
        private ShareGatewayRegistry $gateways,

    ) {}

    public function handle(SetDefaultShareGatewayCommand $command): void
    {
        $this->policy->assertEditor($command->dispatchedBy());
        ShareInstallation::create();
        $configuration = $this->configuration->enabledWithId($command->configurationId)->one()->resolve();
        $setupCheck = $this->gateways->setupCheckOf($configuration);

        if (! $setupCheck->isComplete()) {
            throw GatewayNotSetUp::forDefault($configuration->gateway_key, $setupCheck->problems);
        }

        if ($configuration->is_default) {
            return;
        }

        foreach (array_values($this->configuration->defaultsOtherThan($configuration->id)->many()->resolve()->all()) as $previousDefault) {
            $previousDefault->loseDefault();
        }

        $configuration->makeDefault();
    }
}
