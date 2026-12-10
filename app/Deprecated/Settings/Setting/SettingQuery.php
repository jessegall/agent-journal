<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Setting;

use App\Deprecated\Http\Navigation\Contracts\GroupDeclaration;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\Dtos\GroupReference;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\Exceptions\SettingUnavailable;
use App\Deprecated\Settings\Exceptions\SettingValueInvalid;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Settings\Setting\SettingRegistry;

/**
 * Turns the address a settings command carries into the registered declaration it names. Every settings handler
 * starts here.
 *
 * @internal
 *
 * @deprecated
 */
final readonly class SettingQuery
{
    public function __construct(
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
     * @throws SettingUnavailable
     */
    public function anySetting(SettingReference $reference): Setting
    {
        return $this->registry->settingAt($reference->owner, $reference->key);
    }

    /**
     * The registered group that can be switched off; a plain group is refused.
     *
     * @throws SettingUnavailable
     * @throws SettingValueInvalid
     */
    public function toggleGroup(GroupReference $reference): ToggleGroup
    {
        $group = $this->registry->groupAt($reference->owner, $reference->key);

        if ($this->isToggleGroup($group)) {
            return $group;
        }

        throw SettingValueInvalid::notToggleGroup(
            $reference->owner,
            $reference->key,
        );
    }

    /** @phpstan-assert-if-true ToggleGroup $group */
    private function isToggleGroup(GroupDeclaration $group): bool
    {
        return $group instanceof ToggleGroup;
    }
}
