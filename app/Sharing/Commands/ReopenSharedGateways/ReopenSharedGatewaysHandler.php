<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ReopenSharedGateways;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\GatewayRunHolder;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Holds the gateways for the new run, then, under each configuration's lock, requests an open of every configuration
 * that serves a live, unexpired share and has no open waiting already.
 */
final readonly class ReopenSharedGatewaysHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ShareGatewayConfigurationResolver $configuration,

        #[Resolver]
        private ShareResolver $share,

        #[Resolver]
        private ShareGatewayOperationResolver $operation,

        // ----------[ Dependencies ]----------

        private GatewayRunHolder $runs,

    ) {}

    public function handle(ReopenSharedGatewaysCommand $command): int
    {
        $this->runs->hold($command->runId);
        $configurations = array_values($this->configuration->allById($this->share->reopenableConfigurations()->resolve())->many()->resolve()->all());

        $ids = array_map(
            fn (ShareGatewayConfiguration $configuration) => $configuration->id,
            $configurations,
        );

        $waiting = $this->operation->configurationsWaitingToOpen($ids)->resolve();

        $reopenable = [];

        foreach ($configurations as $configuration) {
            if ($configuration->isDisabled() || in_array($configuration->id, $waiting, true)) {
                continue;
            }

            $reopenable[] = $configuration;
        }

        ShareGatewayOperation::createManyForConfigurations($reopenable, GatewayOperationType::Open);

        return count($reopenable);
    }
}
