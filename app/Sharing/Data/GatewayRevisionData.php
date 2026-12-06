<?php

declare(strict_types=1);

namespace App\Sharing\Data;

use App\Resolvers\Sharing\ShareGatewayEndpointResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Sharing\Support\Gateways\Data\GatewayConfigurationPin;
use App\Sharing\Support\ShareGatewayRegistry;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One gateway settings revision on the owner's gateway page: its settings and the names of its secrets (never their
 * values), whether it is the default or disabled, why it is not ready, whether its endpoint answers, and the shares
 * disabling it would revoke.
 */
#[TypeScript]
final class GatewayRevisionData extends Data
{
    #[Computed]
    public string $gatewayKey {
        get => $this->settings->gatewayKey;
    }

    #[Computed]
    public string $executableVersion {
        get => $this->settings->executableVersion;
    }

    #[Computed]
    public string $providerHost {
        get => $this->settings->providerHost;
    }

    #[Computed]
    public string $publicOrigin {
        get => $this->settings->publicOrigin;
    }

    #[Computed]
    public int $listenerPort {
        get => $this->settings->listenerPort;
    }

    /** @var list<string> */
    #[Computed]
    public array $secretReferences {
        get => $this->settings->secretReferences;
    }

    /**
     * @param  list<string>  $setupProblems
     * @param  list<RootShareData>  $dependentShares
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Hidden]
        public readonly GatewayConfigurationPin $settings,
        public readonly int $version,
        public readonly bool $isDefault,
        public readonly bool $isDisabled,
        public readonly array $setupProblems,
        public readonly bool|null $isHealthy,
        #[DataCollectionOf(RootShareData::class)]
        public readonly array $dependentShares,
    ) {}

    /**
     * The revision as the owner sees it, its setup check asked of its gateway in the registry.
     */
    public static function fromConfiguration(
        ShareGatewayConfiguration $configuration,
        ShareGatewayRegistry $gateways,
    ): self {
        $configurationResource = $configuration->asResource();

        $settings = $configuration->settings;

        return self::from([
            'id' => $configurationResource->id,
            'settings' => $settings,
            'version' => $configurationResource->configurationVersion,
            'isDefault' => $configurationResource->isDefault,
            'isDisabled' => $configuration->isDisabled(),
            'setupProblems' => $gateways->setupProblemsOf($configuration),
            'isHealthy' => self::endpointHealthOf($configuration),
            'dependentShares' => ShareResolver::openFor($configuration->id)->resolve(),
        ]);
    }

    /**
     * Whether the newest running endpoint of this revision answers; null while none runs.
     */
    private static function endpointHealthOf(ShareGatewayConfiguration $configuration): bool|null
    {
        $endpoint = ShareGatewayEndpointResolver::newestRunningFor($configuration->id)->optional()->resolve();

        return $endpoint->map(static fn (ShareGatewayEndpoint $running) => $running->isHealthy())->getOrElse(null);
    }
}
