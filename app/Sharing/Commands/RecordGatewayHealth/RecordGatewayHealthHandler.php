<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordGatewayHealth;

use App\Bus\Attributes\Atomic;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\HoldGatewayRun\HoldGatewayRunCommand;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Concerns\RefusesStaleGatewayRuns;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Renews the run's hold on the gateways and notes a healthy endpoint version it holds; an unhealthy report leaves the
 * last healthy time to age. Shares and their deadlines are left alone.
 *
 * @deprecated
 */
#[Atomic]
final readonly class RecordGatewayHealthHandler extends SharingCommandHandler
{
    use LocksShareInstallation;
    use RefusesStaleGatewayRuns;

    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShareGatewayConfigurationResolver $configuration,

    ) {}

    /**
     * @return Generator<int, HoldGatewayRunCommand, mixed, void>
     */
    public function handle(RecordGatewayHealthCommand $command): Generator
    {
        $runId = $command->runId;

        $this->assertHolding($runId);

        yield new HoldGatewayRunCommand($runId);

        $configuration = $this->configuration->byId($command->configurationId)->resolve();

        $version = $command->endpointVersion;

        $endpoint = $configuration->endpointOf($version, $runId)->firstOr(
            static fn () => throw GatewayLeaseRefused::forEndpoint($configuration->id, $version),
        );

        if ($this->isHealthy($command)) {
            $endpoint->recordHealthy();
        }
    }

    /**
     * Refuses a run that no longer holds the gateways, under the installation lock.
     */
    private function assertHolding(string $runId): void
    {
        $installation = $this->lockedInstallation();
        $this->assertCurrentGatewayRun($installation, $runId);
    }

    private function isHealthy(RecordGatewayHealthCommand $command): bool
    {
        return (bool) ($command->isHealthy);
    }
}
