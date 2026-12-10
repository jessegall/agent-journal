<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Contracts\EnabledSettingsGroup;
use App\Deprecated\Settings\Contracts\SettingsSnapshot as SettingsSnapshotContract;
use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\EnumSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Exceptions\GroupSnapshotRequired;
use App\Deprecated\Settings\Exceptions\SettingStorageInvalid;
use App\Deprecated\Settings\Exceptions\SettingUnavailable;
use BackedEnum;
use App\Deprecated\Settings\StoredSettingSet;
use App\Deprecated\Settings\DisabledSettingsGroup;

/**
 * Every setting of one owner from one read at one revision: the plain groups' settings directly and each group that
 * can be switched off through group(). It lives no longer than the request or job that took it.
 *
 * @deprecated
 */
final readonly class SettingsSnapshot implements SettingsSnapshotContract
{
    public string $owner;

    public int $revision;

    public function __construct(private StoredSettingSet $stored)
    {
        $this->owner = $stored->owner;
        $this->revision = $stored->revision;
    }

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function group(ToggleGroup $group): EnabledSettingsGroup|DisabledSettingsGroup
    {
        return $this->stored->group($group);
    }

    /**
     * @throws SettingUnavailable
     * @throws GroupSnapshotRequired
     * @throws SettingStorageInvalid
     */
    public function string(StringSetting $setting): string
    {
        $this->stored->requirePlain($setting);

        return $this->stored->string($setting);
    }

    /**
     * @throws SettingUnavailable
     * @throws GroupSnapshotRequired
     * @throws SettingStorageInvalid
     */
    public function boolean(BooleanSetting $setting): bool
    {
        $this->stored->requirePlain($setting);

        return $this->stored->boolean($setting);
    }

    /**
     * @throws SettingUnavailable
     * @throws GroupSnapshotRequired
     * @throws SettingStorageInvalid
     */
    public function integer(IntegerSetting $setting): int
    {
        $this->stored->requirePlain($setting);

        return $this->stored->integer($setting);
    }

    /**
     * @throws SettingUnavailable
     * @throws GroupSnapshotRequired
     * @throws SettingStorageInvalid
     */
    public function decimal(DecimalSetting $setting): Decimal
    {
        $this->stored->requirePlain($setting);

        return $this->stored->decimal($setting);
    }

    /**
     * @template TValue of string|int
     *
     * @param  ChoiceSetting<TValue>  $setting
     * @return TValue
     *
     * @throws SettingUnavailable
     * @throws GroupSnapshotRequired
     * @throws SettingStorageInvalid
     */
    public function choice(ChoiceSetting $setting): string|int
    {
        $this->stored->requirePlain($setting);

        return $this->stored->choice($setting);
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  EnumSetting<TEnum>  $setting
     * @return TEnum
     *
     * @throws SettingUnavailable
     * @throws GroupSnapshotRequired
     * @throws SettingStorageInvalid
     */
    public function enum(EnumSetting $setting): BackedEnum
    {
        $this->stored->requirePlain($setting);

        return $this->stored->enum($setting);
    }
}
