<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\EnumSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Exceptions\SettingStorageInvalid;
use App\Deprecated\Settings\Exceptions\SettingUnavailable;
use BackedEnum;

/**
 * A group that can be switched off, read while it was on: the values of its own settings, all at the one revision it
 * was read at, whatever is written later.
 *
 * @deprecated
 */
interface EnabledSettingsGroup
{
    public string $owner { get; }

    public string $key { get; }

    public int $revision { get; }

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function string(StringSetting $setting): string;

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function boolean(BooleanSetting $setting): bool;

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function integer(IntegerSetting $setting): int;

    /**
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function decimal(DecimalSetting $setting): Decimal;

    /**
     * @template TValue of string|int
     *
     * @param  ChoiceSetting<TValue>  $setting
     * @return TValue
     *
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function choice(ChoiceSetting $setting): string|int;

    /**
     * @template TEnum of BackedEnum
     *
     * @param  EnumSetting<TEnum>  $setting
     * @return TEnum
     *
     * @throws SettingUnavailable
     * @throws SettingStorageInvalid
     */
    public function enum(EnumSetting $setting): BackedEnum;
}
