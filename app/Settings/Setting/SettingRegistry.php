<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Http\Navigation\Contracts\GroupDeclaration;
use App\Settings\Contracts\Setting;
use App\Settings\Contracts\SettingsDefinition;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\EmptySettingsDefinition;
use App\Settings\Exceptions\SettingDeclarationInvalid;
use App\Settings\Exceptions\SettingHandleUnknown;
use App\Settings\Exceptions\SettingUnavailable;

/**
 * Every owner's settings definition, checked once at start-up and never changed. A setting or group resolves to its
 * owner and key only as the exact object its owner registered.
 */
final readonly class SettingRegistry
{
    public const string CORE = 'Core';

    public const int SETTINGS_PER_OWNER = 500;

    public const int GROUPS_PER_OWNER = 100;

    /**
     * @param  array<string, SettingsDefinition>  $definitions
     * @param  array<int, SettingAddress>  $addresses  keyed by the object id of each registered setting and group
     * @param  array<int, GroupDeclaration>  $groups  the group of each registered setting, keyed by the setting's
     *                                                object id
     */
    private function __construct(private array $definitions, private array $addresses, private array $groups) {}

    /**
     * @param  array<string, SettingsDefinition>  $definitions  keyed by owner name, Core first
     *
     * @throws SettingDeclarationInvalid
     */
    public static function from(array $definitions): self
    {
        if (self::hasNoFirstCoreDefinition($definitions)) {
            throw SettingDeclarationInvalid::coreNotFirst();
        }

        return self::registerDefinitions($definitions);
    }

    /**
     * @return array<string, SettingsDefinition>
     */
    public function definitions(): array
    {
        return $this->definitions;
    }

    /**
     * @throws SettingHandleUnknown
     */
    public function definition(string $owner): SettingsDefinition
    {
        return $this->definitions[$owner] ?? throw SettingHandleUnknown::owner($owner);
    }

    /**
     * The owner a registered definition belongs to, known by the exact object registered.
     *
     * @throws SettingHandleUnknown
     */
    public function ownerOfDefinition(SettingsDefinition $definition): string
    {
        $owner = array_search($definition, $this->definitions, true);

        if ($this->isOwnerText($owner)) {
            return $owner;
        }

        throw SettingHandleUnknown::definition($definition::class);
    }

    /**
     * @throws SettingHandleUnknown
     */
    public function ownerOf(Setting|GroupDeclaration $handle): SettingAddress
    {
        return $this->addresses[spl_object_id($handle)]
            ?? throw SettingHandleUnknown::for($handle::class, $handle->key());
    }

    /**
     * The group a registered setting is declared in.
     *
     * @throws SettingHandleUnknown
     */
    public function groupOf(Setting $setting): GroupDeclaration
    {
        return $this->groups[spl_object_id($setting)]
            ?? throw SettingHandleUnknown::for($setting::class, $setting->key());
    }

    /**
     * The registered setting an address names, for a command that carries only the address.
     *
     * @throws SettingUnavailable
     */
    public function settingAt(string $owner, string $key): Setting
    {
        foreach ($this->groupsOf($owner) as $group) {
            foreach ($group->settings() as $setting) {
                if ($this->hasSettingKey($setting, $key)) {
                    return $setting;
                }
            }
        }

        throw SettingUnavailable::for($owner, $key);
    }

    /**
     * The registered group an address names, for a command that carries only the address.
     *
     * @throws SettingUnavailable
     */
    public function groupAt(string $owner, string $key): GroupDeclaration
    {
        foreach ($this->groupsOf($owner) as $group) {
            if ($this->hasGroupKey($group, $key)) {
                return $group;
            }
        }

        throw SettingUnavailable::for($owner, $key);
    }

    /**
     * Whether a registered setting sits in a group that can be switched off, so it is read through its group.
     *
     * @throws SettingHandleUnknown
     */
    public function isInToggleGroup(Setting $setting): bool
    {
        return $this->groupOf($setting) instanceof ToggleGroup;
    }

    /**
     * The groups of an owner, none for a name no definition is registered under.
     *
     * @return list<GroupDeclaration>
     */
    private function groupsOf(string $owner): array
    {
        if ($this->isDeclaredOwner($owner)) {
            return $this->definitions[$owner]->groups();
        }

        return [];
    }

    /**
     * @return array<int, SettingAddress>
     *
     * @throws SettingDeclarationInvalid
     */
    private static function addressesOf(string $owner, SettingsDefinition $definition): array
    {
        $groups = $definition->groups();

        $groupCount = count($groups);

        if ($groupCount > self::GROUPS_PER_OWNER) {
            throw SettingDeclarationInvalid::tooManyGroups($owner, self::GROUPS_PER_OWNER);
        }

        $addresses = [];
        $groupKeys = [];
        $settingKeys = [];

        foreach ($groups as $group) {
            $groupKey = $group->key();
            $hasGroupKey = isset($groupKeys[$groupKey]);

            if ($hasGroupKey) {
                throw SettingDeclarationInvalid::groupTwice($owner, $groupKey);
            }

            $groupKeys[$groupKey] = true;
            $addresses[spl_object_id($group)] = new SettingAddress($owner, $groupKey);

            foreach ($group->settings() as $setting) {
                $settingKey = $setting->key();
                $hasSettingKey = isset($settingKeys[$settingKey]);

                if ($hasSettingKey) {
                    throw SettingDeclarationInvalid::settingTwice($owner, $settingKey);
                }

                $settingKeys[$settingKey] = true;
                $addresses[spl_object_id($setting)] = new SettingAddress($owner, $settingKey);
            }
        }

        if (self::exceedsSettingLimit($settingKeys)) {
            throw SettingDeclarationInvalid::tooManySettings($owner, self::SETTINGS_PER_OWNER);
        }

        return $addresses;
    }

    /** @param array<string, SettingsDefinition> $definitions */
    private static function registerDefinitions(array $definitions): self
    {
        $ownerNames = [];
        $definitionOwners = [];
        $addresses = [];
        $groups = [];

        foreach ($definitions as $owner => $definition) {
            $ownerKey = strtolower($owner);
            $hasOwner = isset($ownerNames[$ownerKey]);

            if ($hasOwner) {
                throw SettingDeclarationInvalid::ownerTwice($owner);
            }

            $ownerNames[$ownerKey] = true;

            if (self::hasSharedDefinition($definition, $definitionOwners)) {
                throw SettingDeclarationInvalid::definitionTwice($owner, $definition::class);
            }

            $definitionOwners[$definition::class] = $owner;
            $addresses += self::addressesOf($owner, $definition);

            foreach ($definition->groups() as $group) {
                foreach ($group->settings() as $setting) {
                    $groups[spl_object_id($setting)] = $group;
                }
            }
        }

        return new self($definitions, $addresses, $groups);
    }

    /** @param array<class-string<SettingsDefinition>, string> $definitionOwners */
    private static function hasSharedDefinition(SettingsDefinition $definition, array $definitionOwners): bool
    {
        return isset($definitionOwners[$definition::class]) && ! $definition instanceof EmptySettingsDefinition;
    }

    /** @phpstan-assert-if-true string $owner */
    private function isOwnerText(mixed $owner): bool
    {
        return is_string($owner);
    }

    private function isDeclaredOwner(string $owner): bool
    {
        return array_key_exists($owner, $this->definitions);
    }

    private function hasSettingKey(\App\Settings\Contracts\Setting $setting, string $key): bool
    {
        return $setting->key() === $key;
    }

    private function hasGroupKey(\App\Http\Navigation\Contracts\GroupDeclaration $group, string $key): bool
    {
        return $group->key() === $key;
    }

    /** @param  array<array-key, mixed>  $definitions */
    private static function hasNoFirstCoreDefinition(array $definitions): bool
    {
        return array_key_first($definitions) !== self::CORE;
    }

    /** @param  array<array-key, mixed>  $settingKeys */
    private static function exceedsSettingLimit(array $settingKeys): bool
    {
        return count($settingKeys) > self::SETTINGS_PER_OWNER;
    }
}
