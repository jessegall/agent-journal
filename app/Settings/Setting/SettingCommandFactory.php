<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Http\Navigation\Contracts\GroupDeclaration;
use App\Settings\Commands\SetSetting\SetSettingCommand;
use App\Settings\Commands\SwitchSettingGroup\SwitchSettingGroupCommand;
use App\Settings\Contracts\Setting;
use App\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\ChoiceSetting;
use App\Settings\Declarations\DecimalSetting;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Dtos\BooleanSettingValue;
use App\Settings\Dtos\Decimal;
use App\Settings\Dtos\DecimalSettingValue;
use App\Settings\Dtos\GroupReference;
use App\Settings\Dtos\InheritedSettingValue;
use App\Settings\Dtos\IntegerChoiceValue;
use App\Settings\Dtos\IntegerSettingValue;
use App\Settings\Dtos\SettingReference;
use App\Settings\Dtos\TextChoiceValue;
use App\Settings\Dtos\TextSettingValue;
use App\Settings\Enums\GroupSwitch;
use App\Settings\Exceptions\SettingHandleUnknown;

/**
 * Builds the settings commands from the registered declarations, addressing each by its registered owner and key.
 * Building a command grants nothing: its handler checks who runs it, the value and the revision again.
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
    public function switchGroup(
        ToggleGroup $group,
        GroupSwitch $switch,
        int $expectedRevision,
    ): SwitchSettingGroupCommand {
        return new SwitchSettingGroupCommand($this->groupReference($group), $switch, $expectedRevision);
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
    private function groupReference(GroupDeclaration $group): GroupReference
    {
        $address = $this->registry->ownerOf($group);

        return new GroupReference($address->owner, $address->key);
    }
}
