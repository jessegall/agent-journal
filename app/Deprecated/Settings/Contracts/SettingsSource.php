<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\EnumSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\DisabledSettingsGroup;
use App\Deprecated\Settings\Dtos\Decimal;
use BackedEnum;
use App\Deprecated\Settings\Contracts\EnabledSettingsGroup;
use App\Deprecated\Settings\Contracts\SettingsDefinition;
use App\Deprecated\Settings\Contracts\SettingsSnapshot;

/**
 * The current value of any registered setting, for whoever runs, with or without an actor: its stored override or its
 * declared default. A setting of a group that can be switched off is read through group().
 *
 * @deprecated
 */
interface SettingsSource
{
    /**
     * The text the setting holds now, or its default.
     */
    public function string(StringSetting $setting): string;

    /**
     * The yes or no the setting holds now, or its default.
     */
    public function boolean(BooleanSetting $setting): bool;

    /**
     * The whole number the setting holds now, or its default.
     */
    public function integer(IntegerSetting $setting): int;

    /**
     * The decimal the setting holds now, or its default.
     */
    public function decimal(DecimalSetting $setting): Decimal;

    /**
     * @template TValue of string|int
     *
     * @param  ChoiceSetting<TValue>  $setting
     * @return TValue
     */
    public function choice(ChoiceSetting $setting): string|int;

    /**
     * @template TEnum of BackedEnum
     *
     * @param  EnumSetting<TEnum>  $setting
     * @return TEnum
     */
    public function enum(EnumSetting $setting): BackedEnum;

    /**
     * The group of settings with its toggle, switched on or off.
     */
    public function group(ToggleGroup $group): EnabledSettingsGroup|DisabledSettingsGroup;

    /**
     * Every setting of the definition as it stands now, read once.
     */
    public function snapshot(SettingsDefinition $definition): SettingsSnapshot;
}
