<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;

/**
 * Whether the journal listens for machines on its local network.
 */
final readonly class MachineNetwork
{
    public const string SETTING = 'terminals.machine_network';

    private const string OFF = 'off';

    private const string NETWORK = 'network';

    public function __construct(private Settings $settings) {}

    /**
     * The owner-controlled setting shown on the Machines page.
     */
    public static function declaration(): SettingDeclaration
    {
        return new SettingDeclaration(
            self::SETTING,
            __('terminals.machines.network'),
            __('terminals.machines.network_description'),
            SettingGroup::Domain,
            SettingType::Choice,
            self::OFF,
            choices: self::choices(...),
        );
    }

    /**
     * Whether the network-only HTTPS port may answer a machine.
     */
    public function isOn(): bool
    {
        return $this->settings->textOf(self::SETTING) === self::NETWORK;
    }

    /**
     * Where machines may reach a local installation.
     *
     * @return list<SettingChoiceData>
     */
    private static function choices(): array
    {
        $off = __('terminals.machines.network_off');
        $network = __('terminals.machines.network_local');

        return [SettingChoiceData::of(self::OFF, $off), SettingChoiceData::of(self::NETWORK, $network)];
    }
}
