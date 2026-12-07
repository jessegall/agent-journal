<?php

declare(strict_types=1);

namespace App\Settings\Contracts;

use App\Settings\Commands\SetSetting\SetSettingCommand;
use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\ChoiceSetting;
use App\Settings\Declarations\DecimalSetting;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Dtos\Decimal;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Exceptions\SettingHandleUnknown;

/**
 * Builds the settings commands from the registered declarations, addressing each by its registered owner and key.
 * Building a command grants nothing: its handler checks who runs it, the value and the revision again.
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

    /**
     * @throws SettingHandleUnknown
     */
    public function switchGroup(
        ToggleGroup $group,
        GroupSwitch $switch,
        int $expectedRevision,
    ): SwitchSettingGroupCommand;
}
