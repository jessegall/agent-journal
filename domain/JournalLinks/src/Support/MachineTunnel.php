<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;

/**
 * Controls whether the public tunnel accepts requests from connected machines.
 */
final readonly class MachineTunnel
{
    public const string SETTING = 'journal-links.machine_tunnel';

    public function __construct(private Settings $settings) {}

    /**
     * The owner-controlled switch on the tunnel settings page.
     */
    public static function declaration(): SettingDeclaration
    {
        return new SettingDeclaration(
            self::SETTING,
            __('journal-links.settings.machine_tunnel.label'),
            __('journal-links.settings.machine_tunnel.description'),
            SettingGroup::Domain,
            SettingType::Switch,
            false,
            isForUsers: true,
        );
    }

    /**
     * Whether the owner has opened the tunnel to machines.
     */
    public function isOn(): bool
    {
        return $this->settings->isOn(self::SETTING);
    }
}
