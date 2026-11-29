<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartTunnel;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\CallbackIngress;
use App\Settings\Commands\SetBooleanSetting\SetBooleanSettingCommand;
use App\Settings\Contracts\SettingCommands;
use App\Settings\CoreSettings;
use Generator;

/**
 * Sets whether the tunnel is kept open, then opens its gateway.
 */
final readonly class StartTunnelHandler implements CommandHandler
{
    public function __construct(
        private CallbackIngress $ingress,
        private SettingCommands $settings,
        private CoreSettings $core,
    ) {}

    /**
     * @return Generator<int, SetBooleanSettingCommand, mixed, void>
     */
    public function handle(StartTunnelCommand $command): Generator
    {
        yield $this->settings->boolean($this->core->tunnelKeptOpen, true, $command->expectedRevision);
        $this->ingress->openGateway();
    }
}
