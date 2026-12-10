<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Contracts\EnabledSettingsGroup as EnabledSettingsGroupContract;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\EnumSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Exceptions\SettingStorageInvalid;
use App\Deprecated\Settings\Exceptions\SettingUnavailable;
use App\Deprecated\Settings\Setting\SettingRegistry;
use BackedEnum;
use App\Deprecated\Settings\StoredSettingSet;

/**
 * A group that can be switched off, read while it was on: the values of its own settings, all at the one revision it
 * was read at, whatever is written later.
 *
 * @deprecated
 */
final readonly class EnabledSettingsGroup implements EnabledSettingsGroupContract
{
    public string $owner;

    public string $key;

    public int $revision;

    public function __construct(
        private ToggleGroup $group,
        private StoredSettingSet $stored,
        private SettingRegistry $registry,
    ) {
        $this->owner = $stored->owner;
        $this->key = $group->key;
        $this->revision = $stored->revision;
    }

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function string(StringSetting $setting): string
    {
        $this->requireMember($setting);

        return $this->stored->string($setting);
    }

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function boolean(BooleanSetting $setting): bool
    {
        $this->requireMember($setting);

        return $this->stored->boolean($setting);
    }

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function integer(IntegerSetting $setting): int
    {
        $this->requireMember($setting);

        return $this->stored->integer($setting);
    }

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function decimal(DecimalSetting $setting): Decimal
    {
        $this->requireMember($setting);

        return $this->stored->decimal($setting);
    }

    /**
     * @template TValue of string|int
     *
     * @param  ChoiceSetting<TValue>  $setting
     * @return TValue
     *
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function choice(ChoiceSetting $setting): string|int
    {
        $this->requireMember($setting);

        return $this->stored->choice($setting);
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  EnumSetting<TEnum>  $setting
     * @return TEnum
     *
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function enum(EnumSetting $setting): BackedEnum
    {
        $this->requireMember($setting);

        return $this->stored->enum($setting);
    }

    /**
     * @throws SettingUnavailable
     */
    private function requireMember(Setting $setting): void
    {
        $this->stored->assertSameSetting($setting);

        if ($this->hasDifferentGroup($setting)) {
            throw SettingUnavailable::for($this->owner, $setting->key());
        }
    }

    private function hasDifferentGroup(Setting $setting): bool
    {
        return $this->registry->groupOf($setting) !== $this->group;
    }
}
