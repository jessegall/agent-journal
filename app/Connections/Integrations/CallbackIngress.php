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
use Illuminate\Container\Attributes\Config;

/**
 * Where a Connect attempt's provider returns the browser to. A public deployment answers on its fixed callback origin
 * and holds nothing open. Otherwise the attempt holds the callback gateway open for ten minutes at most, the gateway
 * opens with the first demand and closes once none is left, and an attempt goes on only while the endpoint serves
 * exactly the configured callback origin.
 */
final readonly class CallbackIngress
{
    public function __construct(
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
        #[Config('journal.integrations.callback_gateway')]
        private string $gatewayConfigurationId,
    ) {}

    public function isPublic(): bool
    {
        return $this->gatewayConfigurationId === '';
    }

    /**
     * Holds the gateway for the attempt and answers the address its provider returns to, once the endpoint serves it.
     */
    public function acquire(string $attemptId, CarbonImmutable $now): CallbackAddress
    {
        if ($this->callbackOrigin === '') {
            throw CallbackIngressRefused::notConfigured();
        }

        if ($this->isPublic()) {
            return CallbackAddress::at($this->callbackOrigin);
        }

        $configuration = ShareGatewayConfiguration::query()->findOrFail($this->gatewayConfigurationId);
        $lease = CallbackLease::reserve($attemptId, $configuration->id, $now);
        $endpoint = ShareGatewayEndpoint::findNewestRunningOf($configuration)->getOrElse(null);

        if ($endpoint === null) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Open);

            throw CallbackIngressRefused::notOpenYet();
        }

        $address = CallbackAddress::at($this->callbackOrigin);

        $servedHost = (string) parse_url($endpoint->public_origin, PHP_URL_HOST);

        if (! $endpoint->isHealthy() || $servedHost !== $address->host()) {
            throw CallbackIngressRefused::addressChanged($address->host(), $servedHost);
        }

        $lease->pinTo($endpoint->endpoint_version);

        return $address;
    }

    /**
     * Ends the attempt's demand; the gateway closes when it was the last.
     */
    public function release(string $attemptId, CarbonImmutable $now): void
    {
        $lease = CallbackLease::query()->where('attempt_id', $attemptId)->first();

        if ($lease === null) {
            return;
        }

        $lease->release($now);
        $this->closeWithoutDemand($now);
    }

    /**
     * Closes the callback gateway once no attempt holds it, as an expired lease or a restart may leave it open.
     */
    public function closeWithoutDemand(CarbonImmutable $now): void
    {
        if ($this->isPublic()) {
            return;
        }

        $configuration = ShareGatewayConfiguration::query()->findOrFail($this->gatewayConfigurationId);

        $isNeeded = CallbackLease::hasLiveOf($configuration->id, $now);

        if (! $isNeeded && ShareGatewayEndpoint::hasAnyRunningOf($configuration)) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }
}
