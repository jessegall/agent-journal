<?php

declare(strict_types=1);

namespace App\Sharing\Data;

use App\Resolvers\Sharing\ShareGatewayEndpointResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Sharing\Support\ShareGatewayRegistry;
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
    /**
     * @param  list<string>  $secretReferences
     * @param  list<string>  $setupProblems
     * @param  list<RootShareData>  $dependentShares
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $gatewayKey,
        public readonly int $version,
        public readonly string $executableVersion,
        public readonly string $providerHost,
        public readonly string $publicOrigin,
        public readonly int $listenerPort,
        public readonly array $secretReferences,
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
            'gatewayKey' => $configurationResource->gatewayKey,
            'version' => $configurationResource->configurationVersion,
            'executableVersion' => $settings->executableVersion,
            'providerHost' => $settings->providerHost,
            'publicOrigin' => $settings->publicOrigin,
            'listenerPort' => $settings->listenerPort,
            'secretReferences' => $settings->secretReferences,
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
