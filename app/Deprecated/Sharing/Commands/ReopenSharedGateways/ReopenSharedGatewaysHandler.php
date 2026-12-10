<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ReopenSharedGateways;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Commands\HoldGatewayRun\HoldGatewayRunCommand;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Sharing\Commands\ReopenSharedGateways\ReopenSharedGatewaysCommand;

/**
 * Holds the gateways for the new run, then, under each configuration's lock, requests an open of every configuration
 * that serves a live, unexpired share and has no open waiting already.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReopenSharedGatewaysHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $configurations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private ShareGatewayConfigurationResolver $configurations,

    ) {}

    /**
     * @return Generator<int, HoldGatewayRunCommand, mixed, int>
     */
    public function handle(ReopenSharedGatewaysCommand $command): Generator
    {
        yield new HoldGatewayRunCommand($command->runId);

        $reopenable = array_values($this->configurations->reopenBatch()->resolve()->all());

        ShareGatewayOperation::createManyForConfigurations($reopenable, GatewayOperationType::Open);

        return count($reopenable);
    }
}
