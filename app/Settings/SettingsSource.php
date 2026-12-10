<?php

declare(strict_types=1);

namespace App\Settings;

use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\Setting;
use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Contracts\SettingsSnapshot as SettingsSnapshotContract;
use App\Settings\Contracts\SettingsSource as SettingsSourceContract;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\ChoiceSetting;
use App\Settings\Declarations\DecimalSetting;
use App\Settings\Declarations\EnumSetting;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Dtos\Decimal;
use App\Settings\Setting\SettingRegistry;
use BackedEnum;

/**
 * Reads settings from the JournalSettings of the request or job, which holds every owner's stored settings; it reads
 * no record itself and never asks who is acting.
 *
 * @deprecated
 */
final readonly class SettingsSource implements SettingsSourceContract
{
    public function __construct(private JournalSettings $settings, private SettingRegistry $registry) {}

    public function string(StringSetting $setting): string
    {
        return $this->plain($setting)->string($setting);
    }

    public function boolean(BooleanSetting $setting): bool
    {
        return $this->plain($setting)->boolean($setting);
    }

    public function integer(IntegerSetting $setting): int
    {
        return $this->plain($setting)->integer($setting);
    }

    public function decimal(DecimalSetting $setting): Decimal
    {
        return $this->plain($setting)->decimal($setting);
    }

    /**
     * @template TValue of string|int
     *
     * @param  ChoiceSetting<TValue>  $setting
     * @return TValue
     */
    public function choice(ChoiceSetting $setting): string|int
    {
        return $this->plain($setting)->choice($setting);
    }

    public function enum(EnumSetting $setting): BackedEnum
    {
        return $this->plain($setting)->enum($setting);
    }

    public function group(ToggleGroup $group): EnabledSettingsGroup|DisabledSettingsGroup
    {
        return $this->stored($this->registry->ownerOf($group)->owner)->group($group);
    }

    public function snapshot(SettingsDefinition $definition): SettingsSnapshotContract
    {
        return new SettingsSnapshot($this->stored($this->registry->ownerOfDefinition($definition)));
    }

    private function plain(Setting $setting): StoredSettingSet
    {
        $stored = $this->stored($this->registry->ownerOf($setting)->owner);
        $stored->requirePlain($setting);

        return $stored;
    }

    private function stored(string $owner): StoredSettingSet
    {
        return $this->settings->ofOwner($owner);
    }
}
