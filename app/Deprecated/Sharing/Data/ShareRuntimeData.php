<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Data;

use App\Deprecated\Resolvers\Sharing\LiveShareRunResolver;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayEndpoint;
use Carbon\CarbonImmutable;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the share's gateway stands at runtime: whether a sharing service holds the gateways at all, and the endpoint
 * version serving the share with its last healthy report, healthy for 45 seconds after it.
 *
 * @deprecated
 */
#[TypeScript]
final class ShareRuntimeData extends Data
{
    public function __construct(
        public readonly bool $isOffline,
        public readonly int|null $endpointVersion,
        public readonly CarbonImmutable|null $lastHealthAt,
        public readonly bool $isHealthy,
    ) {}

    /**
     * The sharing service's hold on the gateways and the newest endpoint serving the share's configuration.
     */
    public static function fromShare(Share $share): self
    {
        $endpoint = self::newestRunningEndpointOf($share);

        $isOffline = ! LiveShareRunResolver::now()->resolve();
        $endpointVersion = $endpoint->map(self::endpointVersionOf(...))->getOrElse(null);

        $lastHealthAt = $endpoint->map(self::lastHealthAtOf(...))->getOrElse(null);

        $isHealthy = $endpoint->map(fn (ShareGatewayEndpoint $running) => $running->isHealthy())->getOrElse(false);

        return new self(
            $isOffline,
            $endpointVersion,
            $lastHealthAt,
            $isHealthy,
        );
    }

    private static function endpointVersionOf(ShareGatewayEndpoint $running): int
    {
        return $running->endpoint_version;
    }

    private static function lastHealthAtOf(ShareGatewayEndpoint $running): CarbonImmutable|null
    {
        return $running->last_health_at;
    }

    /**
     * The newest running endpoint of the share's gateway configuration; none for a proposal, which has no gateway yet.
     *
     * @return Option<ShareGatewayEndpoint>
     */
    private static function newestRunningEndpointOf(Share $share): Option
    {
        if ($share->share_gateway_configuration_id === null) {
            return None::create();
        }

        return ShareGatewayConfigurationResolver::one($share->share_gateway_configuration_id)->resolve()->running_endpoint;
    }
}
