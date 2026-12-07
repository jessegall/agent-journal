<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ConfigureShareGateway;

use App\Bus\Attributes\Atomic;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Commands\RecordShareAudit\RecordShareAuditCommand;
use App\Sharing\Commands\Support\MovesGatewayDefault;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Exceptions\GatewaySecretRefused;
use App\Sharing\Exceptions\UnknownShareGateway;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareInstallation;
use App\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Sharing\Support\Gateways\GatewayConfiguration;
use App\Sharing\Support\Gateways\GatewaySecretStore;
use App\Sharing\Support\ShareGatewayRegistry;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

/**
 * Checks the registered gateway and that every named secret is stored, then under the installation lock
 * writes the gateway's next settings revision and audits the change. Making it the default asks the gateway whether
 * it is ready, a read only, and refuses when it is not.
 */
#[Atomic]
final readonly class ConfigureShareGatewayHandler extends SharingCommandHandler
{
    use MovesGatewayDefault;

    /**
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $previousDefaults
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareGatewayConfigurationResolver $configuration,

        #[Resolve(Resolve::COLLECTION), Lock]
        #[Scoped([new PredicateScope('markedDefault')])]
        private ShareGatewayConfigurationResolver $previousDefaults,

        // ----------[ Dependencies ]----------

        private ShareGatewayRegistry $gateways,
        private GatewaySecretStore $secrets,

    ) {}

    /**
     * @return Generator<int, RecordShareAuditCommand, null, GatewayConfiguration>
     */
    public function handle(ConfigureShareGatewayCommand $command): Generator
    {
        $this->assertConfigurable($command);

        $configuration = $this->newConfiguration($command);

        if ($this->shouldSetDefault($command)) {
            $this->moveDefault($configuration, $this->previousDefaults->resolve());
        }

        yield new RecordShareAuditCommand(ShareAuditType::GatewayChanged, 'configured');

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

        ShareInstallation::create();
        $version = $this->configuration->nextVersionFor($settings->gatewayKey)->resolve();

        return ShareGatewayConfiguration::create($settings, $version);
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
        \App\Sharing\Commands\ConfigureShareGateway\ConfigureShareGatewayCommand $command,
    ): bool
    {
        return (bool) ($command->makesDefault);
    }
}
