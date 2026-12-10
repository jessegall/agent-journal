<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Setting;

use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\ChoiceSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Dtos\BooleanSettingValue;
use App\Deprecated\Settings\Dtos\Decimal;
use App\Deprecated\Settings\Dtos\DecimalSettingValue;
use App\Deprecated\Settings\Dtos\InheritedSettingValue;
use App\Deprecated\Settings\Dtos\IntegerChoiceValue;
use App\Deprecated\Settings\Dtos\IntegerSettingValue;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextChoiceValue;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Exceptions\SettingHandleUnknown;
use App\Deprecated\Settings\Setting\SettingRegistry;

/**
 * Builds the settings commands from the registered declarations, addressing each by its registered owner and key.
 * Building a command grants nothing: its handler checks who runs it, the value and the revision again.
 *
 * @deprecated
 */
final readonly class SettingCommandFactory implements SettingCommandsContract
{
    public function __construct(private SettingRegistry $registry) {}

    /**
     * @throws SettingHandleUnknown
     */
    public function string(StringSetting $setting, string $input, int $expectedRevision): SetSettingCommand
    {
        $settingReference = $this->settingReference($setting);

        return new SetSettingCommand(
            $settingReference,
            new TextSettingValue($input),
            $expectedRevision,
        );
    }

    /**
     * @throws SettingHandleUnknown
     */
    public function boolean(BooleanSetting $setting, bool $input, int $expectedRevision): SetSettingCommand
    {
        $settingReference = $this->settingReference($setting);

        return new SetSettingCommand(
            $settingReference,
            new BooleanSettingValue($input),
            $expectedRevision,
        );
    }

    /**
     * @throws SettingHandleUnknown
     */
    public function integer(IntegerSetting $setting, int $input, int $expectedRevision): SetSettingCommand
    {
        $settingReference = $this->settingReference($setting);

        return new SetSettingCommand(
            $settingReference,
            new IntegerSettingValue($input),
            $expectedRevision,
        );
    }

    /**
     * @throws SettingHandleUnknown
     */
    public function decimal(DecimalSetting $setting, Decimal $input, int $expectedRevision): SetSettingCommand
    {
        $settingReference = $this->settingReference($setting);

        return new SetSettingCommand(
            $settingReference,
            new DecimalSettingValue($input),
            $expectedRevision,
        );
    }

    /**
     * @param  ChoiceSetting<string>  $setting
     *
     * @throws SettingHandleUnknown
     */
    public function stringChoice(ChoiceSetting $setting, string $input, int $expectedRevision): SetSettingCommand
    {
        return new SetSettingCommand($this->settingReference($setting), new TextChoiceValue($input), $expectedRevision);
    }

    /**
     * @param  ChoiceSetting<int>  $setting
     *
     * @throws SettingHandleUnknown
     */
    public function integerChoice(ChoiceSetting $setting, int $input, int $expectedRevision): SetSettingCommand
    {
        $settingReference = $this->settingReference($setting);

        return new SetSettingCommand(
            $settingReference,
            new IntegerChoiceValue($input),
            $expectedRevision,
        );
    }

    /**
     * @throws SettingHandleUnknown
     */
    public function reset(Setting $setting, int $expectedRevision): SetSettingCommand
    {
        return new SetSettingCommand($this->settingReference($setting), new InheritedSettingValue(), $expectedRevision);
    }

    /**
     * @throws SettingHandleUnknown
     */
    private function settingReference(Setting $setting): SettingReference
    {
        $address = $this->registry->ownerOf($setting);

        return new SettingReference($address->owner, $address->key);
    }

    /**
     * @throws SettingHandleUnknown
     */
}
