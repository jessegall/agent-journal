<?php

declare(strict_types=1);

namespace App\Settings;

use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\SettingGroup;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;

/**
 * The settings Core itself declares.
 */
final class CoreSettings implements SettingsDefinition
{
    public readonly StringSetting $displayName;

    public readonly BooleanSetting $fixKnownProblems;

    public readonly SettingGroup $general;

    public readonly BooleanSetting $remoteProjects;

    public readonly SettingGroup $connectedProjects;

    public readonly StringSetting $tunnelAddress;

    public readonly StringSetting $tunnelGateway;

    public readonly BooleanSetting $tunnelKeptOpen;

    public readonly SettingGroup $tunnel;

    /**
     * @param  list<ToggleGroup>  $domainSwitches  the groups that switch each domain, listed after Core's own
     * @param  string  $deployedAddress  the fixed callback address the deployment names, the tunnel's first default
     * @param  string  $deployedGateway  the gateway configuration the deployment names, the tunnel's first default
     */
    public function __construct(
        private readonly array $domainSwitches = [],
        string $deployedAddress = '',
        string $deployedGateway = '',
    ) {
        $this->displayName = StringSetting::make(
            key: 'display_name',
            label: 'Journal name',
            default: 'Journal',
            minimumLength: 1,
            maximumLength: 200,
            description: 'Shown at the top of every page and in the browser tab.',
        );

        $this->fixKnownProblems = BooleanSetting::make(
            key: 'fix_known_problems',
            label: 'Fix known problems myself',
            isDefault: true,
            description: 'The journal applies known fixes and lists what it did in Problems.',
        );

        $this->general = SettingGroup::make(
            'general',
            'General',
            [$this->displayName, $this->fixKnownProblems],
            'What this journal is called and how it fixes known problems.',
        );

        $this->remoteProjects = BooleanSetting::make(
            key: 'remote_projects',
            label: 'Connect projects on other machines',
            isDefault: false,
        );

        $this->connectedProjects = SettingGroup::make(
            'connected_projects',
            'Connected projects',
            [$this->remoteProjects],
            'Let projects on other computers connect to this journal.',
        );

        $this->tunnelAddress = StringSetting::make(
            key: 'tunnel_address',
            label: 'Address',
            default: $deployedAddress,
            maximumLength: 255,
            description: 'The public https address services return to: your own, or the one your gateway serves.',
        );

        $this->tunnelGateway = StringSetting::make(
            key: 'tunnel_gateway',
            label: 'Gateway',
            default: $deployedGateway,
            maximumLength: 255,
            description: 'The gateway configuration that opens a tunnel whenever a service needs to return here.',
        );

        $this->tunnelKeptOpen = BooleanSetting::make(
            key: 'tunnel_kept_open',
            label: 'Kept open',
            isDefault: false,
            description: 'Start keeps the gateway open until Stop; otherwise it opens only while a Connect needs it.',
        );

        $this->tunnel = SettingGroup::make(
            'tunnel',
            'Tunnel',
            [$this->tunnelAddress, $this->tunnelGateway, $this->tunnelKeptOpen],
            'The public https way back to this journal that services return to after you authorize them.',
        );
    }

    public function groups(): array
    {
        return [
            $this->general,
            $this->tunnel,
            $this->connectedProjects,
            ...$this->domainSwitches,
        ];
    }
}
