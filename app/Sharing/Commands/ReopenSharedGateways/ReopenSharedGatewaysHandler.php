<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ReopenSharedGateways;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\GatewayRuns;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Holds the gateways for the new run, then, under each configuration's lock, requests an open of every configuration
 * that serves a live, unexpired share and has no open waiting already.
 */
final readonly class ReopenSharedGatewaysHandler extends SharingCommandHandler
{
    public function __construct(
        private GatewayRuns $runs,
        #[Resolver(lock: true)]
        private ShareGatewayConfigurationResolver $shareGatewayConfigurationResolver,
    ) {}

    public function handle(ReopenSharedGatewaysCommand $command): int
    {
        $this->runs->hold($command->runId);
        $configurations = array_values($this->shareGatewayConfigurationResolver->allById(Share::resolveReopenableConfigurations())->many()->resolve()->all());

        $ids = array_map(
            fn (ShareGatewayConfiguration $configuration) => $configuration->id,
            $configurations,
        );

        $waiting = ShareGatewayOperation::resolveConfigurationsWaitingToOpen($ids);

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
