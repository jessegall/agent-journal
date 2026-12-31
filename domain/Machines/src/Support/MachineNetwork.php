<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Updates\SharedFileReader;
use App\Engine\Updates\UpdateFolder;
use Illuminate\Container\Attributes\Config;

/**
 * Whether the journal listens for machines on its local network.
 */
final readonly class MachineNetwork
{
    public const string SETTING = 'machines.network';

    private const string OFF = 'off';

    private const string NETWORK = 'network';

    public function __construct(
        private Settings $settings,
        private SharedFileReader $shared,
        #[Config('journal.updates.folder')]
        private string $updates,
    ) {}

    /**
     * The owner-controlled setting shown on the Machines page.
     */
    public static function declaration(): SettingDeclaration
    {
        return new SettingDeclaration(
            self::SETTING,
            __('machines.network'),
            __('machines.network_description'),
            SettingGroup::Domain,
            SettingType::Choice,
            self::OFF,
            choices: self::choices(...),
            isForUsers: true,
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
     * Whether the host keeps the port closed, as its Docker cannot open it safely.
     */
    public function isHeldByDocker(): bool
    {
        $path = "{$this->updates}/".UpdateFolder::REPORTS.'/machine-network-closed';

        return $this->isOn() && $this->shared->textOf($path)->isDefined();
    }

    /**
     * Where machines may reach a local installation.
     *
     * @return list<SettingChoiceData>
     */
    private static function choices(): array
    {
        $off = __('machines.network_off');
        $network = __('machines.network_local');

        return [SettingChoiceData::of(self::OFF, $off), SettingChoiceData::of(self::NETWORK, $network)];
    }
}
