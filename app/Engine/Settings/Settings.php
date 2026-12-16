<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;

/**
 * The value of every declared setting: what a user gave it, or its default.
 */
final readonly class Settings
{
    public function __construct(
        private SettingDeclarationRegistry $declarations,
        private DomainRegistry $domains,
    ) {}

    /**
     * The value of the setting, its default when none is stored.
     *
     * @param  string  $key
     * @return string|int|bool|list<int>
     */
    public function valueOf(string $key): string|int|bool|array
    {
        $declaration = $this->declarations->find($key)->getOrThrow(SettingRefused::undeclared($key));

        return $this->dataOf($declaration)->value;
    }

    /**
     * The value of a setting that holds a number, its default when none is stored.
     *
     * @param  string  $key
     * @return int
     *
     * @throws SettingRefused when the setting holds no number
     */
    public function numberOf(string $key): int
    {
        $value = $this->valueOf($key);

        if (! is_int($value)) {
            throw SettingRefused::wrongType($key, 'number');
        }

        return $value;
    }

    /**
     * The value of a setting that holds text, its default when none is stored.
     *
     * @param  string  $key
     * @return string
     *
     * @throws SettingRefused when the setting holds no text
     */
    public function textOf(string $key): string
    {
        $value = $this->valueOf($key);

        if (! is_string($value)) {
            throw SettingRefused::wrongType($key, 'text');
        }

        return $value;
    }

    /**
     * The value of a setting that is a switch, its default when none is stored.
     *
     * @param  string  $key
     * @return bool
     *
     * @throws SettingRefused when the setting is no switch
     */
    public function switchOf(string $key): bool
    {
        $value = $this->valueOf($key);

        if (! is_bool($value)) {
            throw SettingRefused::wrongType($key, 'switch');
        }

        return $value;
    }

    /**
     * The value of a setting that holds a list of whole numbers, its default when none is stored.
     *
     * @param  string  $key
     * @return list<int>
     *
     * @throws SettingRefused when the setting holds no list
     */
    public function listOf(string $key): array
    {
        $value = $this->valueOf($key);

        if (! is_array($value)) {
            throw SettingRefused::wrongType($key, 'list');
        }

        return $value;
    }

    /**
     * Whether a switch is on; off while no running domain declares it, as a switch of a domain that is off does nothing.
     */
    public function isOn(string $key): bool
    {
        return $this->declarations->find($key)->map($this->dataOf(...))->filter(self::holdsOn(...))->isDefined();
    }

    /**
     * Every declared setting with its value.
     *
     * @return list<SettingData>
     */
    public function all(): array
    {
        return $this->of(array_values($this->declarations->all()));
    }

    /**
     * Every declared setting of the group with its value, in the order they are declared.
     *
     * @param  SettingGroup  $group
     * @return list<SettingData>
     */
    public function ofGroup(SettingGroup $group): array
    {
        $declarations = array_filter($this->declarations->all(), $group->isGroupOf(...));

        return $this->of(array_values($declarations));
    }

    /**
     * The settings the domain declares with their values while it runs; none while it is off, as only a running
     * domain's settings can change.
     *
     * @param  Domain  $domain
     * @return list<SettingData>
     */
    public function ofDomain(Domain $domain): array
    {
        if ($this->domains->runs($domain::class)) {
            return $this->of($domain->settings());
        }

        return [];
    }

    /**
     * Each of the declared settings with its value, in the order given.
     *
     * @param  list<SettingDeclaration>  $declarations
     * @return list<SettingData>
     */
    public function of(array $declarations): array
    {
        return array_map($this->dataOf(...), $declarations);
    }

    /**
     * Whether the setting holds a switch that is on.
     */
    private static function holdsOn(SettingData $setting): bool
    {
        return $setting->value === true;
    }

    /**
     * The setting with its stored value, or its default when none is stored.
     */
    private function dataOf(SettingDeclaration $declaration): SettingData
    {
        $stored = SettingValue::query()->withKey($declaration->key)->first();
        $value = $stored === null ? $declaration->default : $stored->value;

        return SettingData::ofDeclaration($declaration, $value, $stored !== null);
    }
}
