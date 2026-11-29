<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\CallbackIngressRefused;
use App\Models\Connections\CallbackLease;
use App\Models\Sharing\ShareGatewayConfiguration;
use App\Models\Sharing\ShareGatewayEndpoint;
use App\Models\Sharing\ShareGatewayOperation;
use App\Sharing\Enums\GatewayOperationType;
use Carbon\CarbonImmutable;

/**
 * Where a Connect attempt's provider returns the browser to: a public deployment's fixed callback origin, or the
 * callback gateway, held open by each attempt for ten minutes at most and closed once none holds it; an attempt goes
 * on only while the endpoint serves exactly the configured origin.
 */
final readonly class CallbackIngress
{
    public function __construct(
        private CallbackTunnel $tunnel,
    ) {}

    public function isPublic(): bool
    {
        return $this->tunnel->gateway() === '';
    }

    /**
     * Holds the gateway for the attempt and answers the address its provider returns to, once the endpoint serves it.
     */
    public function acquire(string $attemptId, CarbonImmutable $now): CallbackAddress
    {
        if ($this->tunnel->origin() === '') {
            throw CallbackIngressRefused::notConfigured();
        }

        $address = CallbackAddress::at($this->tunnel->origin());

        if ($this->isPublic()) {
            return $address;
        }

        $configuration = ShareGatewayConfiguration::query()->findOrFail($this->tunnel->gateway());
        $lease = CallbackLease::create($attemptId, $configuration->id, $now);
        $endpoint = ShareGatewayEndpoint::findNewestRunningOf($configuration)->getOrElse(null);

        if ($endpoint === null) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Open);

            throw CallbackIngressRefused::notOpenYet();
        }

        $servedHost = (string) parse_url($endpoint->public_origin, PHP_URL_HOST);

        if (! $endpoint->isHealthy() || $servedHost !== $address->host()) {
            throw CallbackIngressRefused::addressChanged($address->host(), $servedHost);
        }

        $lease->pinTo($endpoint->endpoint_version);

        return $address;
    }

    /**
     * Whether the gateway the tunnel names has an endpoint running now; a tunnel with no gateway has none.
     */
    public function isGatewayRunning(): bool
    {
        return ! $this->isPublic() && ShareGatewayEndpoint::hasAnyRunningOf($this->gatewayConfiguration());
    }

    /**
     * Opens the tunnel's gateway now, for the owner's Start; one already opening or running is left as it is.
     */
    public function openGateway(): void
    {
        $configuration = $this->gatewayConfiguration();
        $isOpening = ShareGatewayOperation::resolveConfigurationsWaitingToOpen([$configuration->id]) !== [];

        if (! $isOpening && ! ShareGatewayEndpoint::hasAnyRunningOf($configuration)) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Open);
        }
    }

    /**
     * Closes the tunnel's gateway now, for the owner's Stop; one not running is left as it is.
     */
    public function closeGateway(): void
    {
        $configuration = $this->gatewayConfiguration();

        if (ShareGatewayEndpoint::hasAnyRunningOf($configuration)) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }

    /**
     * Ends the attempt's demand; the gateway closes when it was the last.
     */
    public function release(string $attemptId, CarbonImmutable $now): void
    {
        foreach (CallbackLease::findHeldBy($attemptId) as $lease) {
            $lease->release($now);
            $this->closeWithoutDemand($now);
        }
    }

    /**
     * Closes the callback gateway once no attempt holds it, as an expired lease or a restart may leave it open.
     */
    public function closeWithoutDemand(CarbonImmutable $now): void
    {
        if ($this->isPublic()) {
            return;
        }

        $configuration = ShareGatewayConfiguration::query()->findOrFail($this->tunnel->gateway());

        $isNeeded = CallbackLease::hasLiveOf($configuration->id, $now);

        if (! $isNeeded && ShareGatewayEndpoint::hasAnyRunningOf($configuration)) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }

    /**
     * @throws CallbackIngressRefused when the tunnel names no gateway
     */
    private function gatewayConfiguration(): ShareGatewayConfiguration
    {
        if ($this->isPublic()) {
            throw CallbackIngressRefused::noGateway();
        }

        return ShareGatewayConfiguration::query()->findOrFail($this->tunnel->gateway());
    }
}
