<?php

declare(strict_types=1);

namespace App\Sharing\Commands\DisableShareGateway;

use App\Access\Contracts\SharePolicy;
use App\Actors\ActorReference;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayEndpointResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Models\ShareAudit;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Models\ShareInstallation;
use App\Sharing\Support\Gateways\GatewayConfiguration;
use App\Sharing\Support\ShareEnding;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(ShareGatewayConfiguration::class, [
    new IdScope(new EntryValue('command.configurationId')),
])]

// ----------[ Class ]----------

/**
 * Locks the installation, the configuration and its unended shares by id; revokes every one of them, then cancels the
 * configuration's waiting opens, requests a close when an endpoint still runs, disables the configuration and audits
 * the change, all in one transaction.
 */
final readonly class DisableShareGatewayHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private SharePolicy $policy,
        private ShareEnding $endings,
        #[Locked]
        private ShareGatewayOperationResolver $shareGatewayOperationResolver,
        #[Resolver]
        private ShareGatewayEndpointResolver $shareGatewayEndpointResolver,
        #[Locked]
        private ShareResolver $shareResolver,

    ) {}

    public function handle(DisableShareGatewayCommand $command): GatewayConfiguration
    {
        $owner = $command->dispatchedBy();
        $this->policy->assertEditor($owner);
        ShareInstallation::create();
        $configuration = $this->configuration->resolve();

        $this->closeAffected($configuration, $owner);

        $configuration->disable();
        ShareAudit::create(null, ShareAuditType::GatewayChanged, $owner, 'disabled');

        return $configuration->to_configuration;
    }

    /**
     * Ends every unfinished request to open the configuration's endpoint as failed: the gateway was disabled.
     */
    private function cancelOpensOf(ShareGatewayConfiguration $configuration): void
    {
        foreach ($this->shareGatewayOperationResolver->unfinishedOpensFor($configuration->id)->many()->resolve() as $open) {
            $open->finish(GatewayOutcome::Failed);
        }
    }

    private function closeAffected(ShareGatewayConfiguration $configuration, ActorReference $actor): void
    {
        $this->endings->revokeAll($this->shareResolver->openServedBy($configuration->id)->resolve(), $actor);
        $this->cancelOpensOf($configuration);

        if ($this->shareGatewayEndpointResolver->hasAnyRunningFor($configuration)->resolve()) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }
}
