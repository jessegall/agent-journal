<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Contracts;

use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Exceptions\SettingHandleUnknown;
use App\Deprecated\Settings\Contracts\Setting;

/**
 * Builds the settings commands from the registered declarations, addressing each by its registered owner and key.
 * Building a command grants nothing: its handler checks who runs it, the value and the revision again.
 *
 * @deprecated
 */
interface SettingCommandFactory
{
    /**
     * @throws SettingHandleUnknown
     */
    public function string(
        StringSetting $setting,
        string $settingInput,
        int $expectedRevision,
    ): SetSettingCommand;

    /**
     * @throws SettingHandleUnknown
     */
    public function boolean(
        BooleanSetting $setting,
        bool $settingInput,
        int $expectedRevision,
    ): SetSettingCommand;

    /**
     * @throws SettingHandleUnknown
     */
    public function integer(
        IntegerSetting $setting,
        int $settingInput,
        int $expectedRevision,
    ): SetSettingCommand;

    /**
     * @throws SettingHandleUnknown
     */
    public function decimal(
        DecimalSetting $setting,
        Decimal $settingInput,
        int $expectedRevision,
    ): SetSettingCommand;

    /**
     * @param  ChoiceSetting<string>  $setting
     *
     * @throws SettingHandleUnknown
     */
    public function stringChoice(
        ChoiceSetting $setting,
        string $settingInput,
        int $expectedRevision,
    ): SetSettingCommand;

    /**
     * @param  ChoiceSetting<int>  $setting
     *
     * @throws SettingHandleUnknown
     */
    public function integerChoice(
        ChoiceSetting $setting,
        int $settingInput,
        int $expectedRevision,
    ): SetSettingCommand;

    /**
     * @throws SettingHandleUnknown
     */
    public function reset(Setting $setting, int $expectedRevision): SetSettingCommand;
}
