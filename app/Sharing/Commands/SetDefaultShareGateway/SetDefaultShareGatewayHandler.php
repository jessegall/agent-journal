<?php

declare(strict_types=1);

namespace App\Sharing\Commands\SetDefaultShareGateway;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Exceptions\GatewayNotSetUp;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareInstallation;
use App\Sharing\Support\ShareGatewayRegistry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ShareGatewayConfiguration::class, new PredicateScope('enabled'))]

/**
 * Under the installation lock, asks the gateway whether it is ready, a read only, then moves the default to the
 * revision; a revision that is the default already changes nothing.
 */
final readonly class SetDefaultShareGatewayHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $previousDefaults
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ShareGatewayConfigurationResolver $configuration,

        #[Resolve(Resolve::COLLECTION), Lock]
        #[Scoped([new PredicateScope('defaultOtherThan', new Bind('configurationId'))])]
        private ShareGatewayConfigurationResolver $previousDefaults,

        // ----------[ Dependencies ]----------

        private ShareGatewayRegistry $gateways,

    ) {}

    public function handle(SetDefaultShareGatewayCommand $command): void
    {
        ShareInstallation::create();

        $configuration = $this->configuration->resolve();

        $setupCheck = $this->gateways->setupCheckOf($configuration);

        if (! $setupCheck->isComplete()) {
            throw GatewayNotSetUp::forDefault($configuration->gateway_key, $setupCheck->problems);
        }

        if ($configuration->is_default) {
            return;
        }

        $this->replaceDefault($configuration);
    }

    private function replaceDefault(ShareGatewayConfiguration $configuration): void
    {
        foreach ($this->previousDefaults->resolve() as $previousDefault) {
            $previousDefault->loseDefault();
        }

        $configuration->makeDefault();
    }
}
