<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordGatewayHealth;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Concerns\RefusesStaleGatewayRuns;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Renews the run's hold on the gateways and notes a healthy endpoint version it holds; an unhealthy report leaves the
 * last healthy time to age. Shares and their deadlines are left alone.
 */
#[RunContext(CommandEntry::ShareGateway, 'sharing supervisor')]
final readonly class RecordGatewayHealthHandler extends SharingCommandHandler
{
    use LocksShareInstallation;
    use RefusesStaleGatewayRuns;

    /**
     * @param  ShareGatewayConfigurationResolver<ShareGatewayConfiguration>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ShareGatewayConfigurationResolver $configuration,

    ) {}

    public function handle(RecordGatewayHealthCommand $command): void
    {
        $runId = $command->runId;

        $this->pauseInstallation($runId);

        $configuration = $this->configuration->resolve();

        $version = $command->endpointVersion;

        $endpoint = $configuration->endpointOf($version, $runId)->firstOr(
            static fn () => throw GatewayLeaseRefused::forEndpoint($configuration->id, $version),
        );

        if ($this->isHealthy($command)) {
            $endpoint->recordHealthy();
        }
    }

    private function pauseInstallation(string $runId): void
    {
        $installation = $this->lockedInstallation();
        $this->assertCurrentGatewayRun($installation, $runId);
        $installation->pauseFor($runId);
    }

    private function isHealthy(RecordGatewayHealthCommand $command): bool
    {
        return (bool) ($command->isHealthy);
    }
}
