<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\DisableShareGateway;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Commands\Support\EndsShares;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\GatewayOutcome;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Sharing\Commands\DisableShareGateway\DisableShareGatewayCommand;

/**
 * Locks the installation, the configuration and its unended shares by id; revokes every one of them, then cancels the
 * configuration's waiting opens, requests a close when an endpoint still runs and disables the configuration, all in
 * one transaction.
 *
 * @deprecated
 */
final readonly class DisableShareGatewayHandler extends SharingCommandHandler
{
    use EndsShares;
    use LocksShareInstallation;

    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShareGatewayConfigurationResolver $configuration,

    ) {}

    public function handle(DisableShareGatewayCommand $command): GatewayConfiguration
    {
        $owner = $command->actor();

        $this->lockedInstallation();

        $configuration = $this->configuration->byId($command->configurationId)->resolve();

        $this->closeAffected($configuration, $owner);
        $configuration->disable();

        return $configuration->to_configuration;
    }

    /**
     * Ends every unfinished request to open the configuration's endpoint as failed: the gateway was disabled.
     */
    private function cancelOpensOf(ShareGatewayConfiguration $configuration): void
    {
        foreach ($configuration->unfinishedOpens as $open) {
            $open->finish(GatewayOutcome::Failed);
        }
    }

    private function closeAffected(ShareGatewayConfiguration $configuration, ActorReference $actor): void
    {
        $openShares = array_values($configuration->openShares->all());
        $this->revokeShares($openShares, $actor);
        $this->cancelOpensOf($configuration);

        if ($configuration->running_endpoint->isDefined()) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }
}
