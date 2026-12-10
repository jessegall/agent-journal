<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ReopenSharedGateways;

use App\Bus\Attributes\Atomic;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\HoldGatewayRun\HoldGatewayRunCommand;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Holds the gateways for the new run, then, under each configuration's lock, requests an open of every configuration
 * that serves a live, unexpired share and has no open waiting already.
 */
#[Atomic]
final readonly class ReopenSharedGatewaysHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $configurations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Scoped(ShareGatewayConfigurationResolver::REOPEN_BATCH)]
        private ShareGatewayConfigurationResolver $configurations,

    ) {}

    /**
     * @return Generator<int, HoldGatewayRunCommand, mixed, int>
     */
    public function handle(ReopenSharedGatewaysCommand $command): Generator
    {
        yield new HoldGatewayRunCommand($command->runId);

        $reopenable = array_values($this->configurations->resolve()->all());

        ShareGatewayOperation::createManyForConfigurations($reopenable, GatewayOperationType::Open);

        return count($reopenable);
    }
}
