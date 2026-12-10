<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Support\Gateways\Data\GatewayConfigurationPin;

/**
 * One immutable settings revision of a gateway configuration: which configuration, its version and its settings.
 *
 * @deprecated
 */
final readonly class GatewayConfiguration
{
    public function __construct(
        public string $configurationId,
        public int $configurationVersion,
        public GatewayConfigurationPin $settings,
    ) {}

    /**
     * The key of the gateway this configuration sets up.
     */
    public function gatewayKey(): string
    {
        return $this->settings->gatewayKey;
    }
}
