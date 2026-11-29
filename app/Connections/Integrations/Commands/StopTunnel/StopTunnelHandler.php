<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StopTunnel;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\CallbackIngress;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Contracts\SettingCommands;
use App\Settings\CoreSettings;
use Generator;

/**
 * Sets whether the tunnel is kept open, then closes its gateway.
 */
final readonly class StopTunnelHandler implements CommandHandler
{
    public function __construct(
        private CallbackIngress $ingress,
        private SettingCommands $settings,
        private CoreSettings $core,
    ) {}

    /**
     * @return Generator<int, SetBooleanSettingCommand, mixed, void>
     */
    public function handle(StopTunnelCommand $command): Generator
    {
        yield $this->settings->boolean($this->core->tunnelKeptOpen, false, $command->expectedRevision);
        $this->ingress->closeGateway();
    }
}
