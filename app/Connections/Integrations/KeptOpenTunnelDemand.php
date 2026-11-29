<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Settings\Contracts\SettingsResolver;
use App\Settings\CoreSettings;
use App\Sharing\Contracts\GatewayDemand;

/**
 * The owner's Start keeps the tunnel's gateway open until Stop, whether or not a Connect needs it.
 */
final readonly class KeptOpenTunnelDemand implements GatewayDemand
{
    public function __construct(
        private CallbackTunnel $tunnel,
        private SettingsResolver $settings,
        private CoreSettings $core,
    ) {}

    public function needs(string $configurationId): bool
    {
        return $configurationId === $this->tunnel->gateway() && $this->settings->boolean($this->core->tunnelKeptOpen);
    }
}
