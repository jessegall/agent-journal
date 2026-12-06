<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Settings\Contracts\Setting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Dtos\GroupReference;
use App\Settings\Dtos\SettingReference;
use App\Settings\Enums\SettingType;
use App\Settings\Exceptions\SettingsAccessRefused;
use App\Settings\Exceptions\SettingUnavailable;
use App\Settings\Exceptions\SettingValueInvalid;
use App\Support\Reflection\Contracts\ReflectorFactory;

/**
 * Turns the address a settings command carries into the registered declaration it names, after checking first that
 * the command's actor may change settings at all. Every settings handler starts here.
 *
 * @internal
 */
final readonly class SettingTargetResolver
{
    public function __construct(
        private SettingsAccessGate $gate,
        private SettingRegistry $registry,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * The registered setting of exactly this declaration class.
     *
     * @template TSetting of Setting
     *
     * @param  class-string<TSetting>  $declaration
     * @return TSetting
     *
     * @throws SettingsAccessRefused
     * @throws SettingUnavailable
     * @throws SettingValueInvalid
     */
    public function setting(SettingReference $reference, string $declaration, SettingType $commandType): Setting
    {
        $setting = $this->anySetting($reference);

        if ($this->reflectors->make($declaration)->isInstance($setting)) {
            return $setting;
        }

        throw SettingValueInvalid::for($reference->owner, $reference->key, $commandType);
    }

    /**
     * The registered setting, whatever its declaration class.
     *
     * @throws SettingsAccessRefused
     * @throws SettingUnavailable
     */
    public function anySetting(SettingReference $reference): Setting
    {
        $this->gate->assertAllowed();

        return $this->registry->settingAt($reference->owner, $reference->key);
    }

    /**
     * The registered group that can be switched off; a plain group is refused.
     *
     * @throws SettingsAccessRefused
     * @throws SettingUnavailable
     * @throws SettingValueInvalid
     */
    public function toggleGroup(GroupReference $reference): ToggleGroup
    {
        $this->gate->assertAllowed();
        $group = $this->registry->groupAt($reference->owner, $reference->key);

        if ($group instanceof ToggleGroup) {
            return $group;
        }

        throw SettingValueInvalid::notToggleGroup(
            $reference->owner,
            $reference->key,
        );
    }
}
