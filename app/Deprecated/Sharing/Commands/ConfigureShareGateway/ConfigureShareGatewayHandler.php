<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\ConfigureShareGateway;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Commands\MoveGatewayDefault\MoveGatewayDefaultCommand;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use App\Deprecated\Sharing\Exceptions\GatewaySecretRefused;
use App\Deprecated\Sharing\Exceptions\UnknownShareGateway;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewaySecretStore;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;
use App\Deprecated\Sharing\Commands\ConfigureShareGateway\ConfigureShareGatewayCommand;

/**
 * Checks the registered gateway and that every named secret is stored, then under the installation lock
 * writes the gateway's next settings revision and audits the change. Making it the default asks the gateway whether
 * it is ready, a read only, and refuses when it is not.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ConfigureShareGatewayHandler extends SharingCommandHandler
{
    use LocksShareInstallation;

    /**
     * @param  ShareGatewayConfigurationResolver<Option<ShareGatewayConfiguration>>  $configuration
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private ShareGatewayRegistry $gateways,
        private GatewaySecretStore $secrets,

    ) {}

    /**
     * @return Generator<int, MoveGatewayDefaultCommand, mixed, GatewayConfiguration>
     */
    public function handle(ConfigureShareGatewayCommand $command): Generator
    {
        $this->assertConfigurable($command);

        $configuration = $this->newConfiguration($command);

        if ($this->shouldSetDefault($command)) {
            yield new MoveGatewayDefaultCommand($configuration->id);
        }

        return $configuration->to_configuration;
    }

    /**
     * The gateway's next configuration revision, of the installation's sharing.
     */
    private function newConfiguration(ConfigureShareGatewayCommand $command): ShareGatewayConfiguration
    {
        $settings = new GatewayConfigurationPin(
            $command->gatewayKey,
            $command->executableVersion,
            $command->providerHost,
            $command->publicOrigin,
            $command->listenerPort,
            $command->secretReferences,
        );

        $this->lockedInstallation();
        $version = $this->nextVersion($command);

        return ShareGatewayConfiguration::create($settings, $version);
    }

    /**
     * The version after the gateway's latest configuration; 1 for its first.
     */
    private function nextVersion(ConfigureShareGatewayCommand $command): int
    {
        $latest = $this->configuration->forGateway($command->gatewayKey)->newestVersion()->resolve();

        return $latest->map($this->versionAfter(...))->getOrElse(1);
    }

    private function versionAfter(ShareGatewayConfiguration $configuration): int
    {
        return $configuration->configuration_version + 1;
    }

    private function assertConfigurable(ConfigureShareGatewayCommand $command): void
    {
        $gatewayKey = $command->gatewayKey;

        if (! $this->gateways->has($gatewayKey)) {
            throw UnknownShareGateway::forKey($gatewayKey);
        }

        foreach ($command->secretReferences as $reference) {
            if (! $this->secrets->has($reference)) {
                throw GatewaySecretRefused::missing($reference);
            }
        }
    }

    private function shouldSetDefault(
        ConfigureShareGatewayCommand $command,
    ): bool {
        return (bool) ($command->makesDefault);
    }
}
