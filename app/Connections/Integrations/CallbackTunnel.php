<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Settings\Contracts\SettingsResolver;
use App\Settings\CoreSettings;

/**
 * The way back to this journal that a service returns to after consent, as the owner set it in Settings, Tunnel: a
 * fixed https address of their own, or a gateway configuration that opens a tunnel for each attempt.
 */
final readonly class CallbackTunnel
{
    public function __construct(private SettingsResolver $settings, private CoreSettings $core) {}

    /**
     * The fixed address services return to, or '' when none is set.
     */
    public function origin(): string
    {
        return $this->settings->string($this->core->tunnelAddress);
    }

    /**
     * The gateway configuration that opens a tunnel for an attempt, or '' when none is set.
     */
    public function gateway(): string
    {
        return $this->settings->string($this->core->tunnelGateway);
    }
}
