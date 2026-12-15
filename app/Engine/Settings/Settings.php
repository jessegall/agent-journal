<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;

/**
 * The value of every declared setting: what a user gave it, or its default.
 */
final readonly class Settings
{
    public function __construct(private SettingDeclarationRegistry $declarations) {}

    /**
     * The value of the setting, its default when none is stored.
     */
    public function valueOf(string $key): string|int|bool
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
     * Every declared setting with its value.
     *
     * @return list<SettingData>
     */
    public function all(): array
    {
        return $this->of(array_values($this->declarations->all()));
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
     * The setting with its stored value, or its default when none is stored.
     */
    private function dataOf(SettingDeclaration $declaration): SettingData
    {
        $stored = SettingValue::query()->withKey($declaration->key)->first();
        $value = $stored === null ? $declaration->default : $stored->value;

        return SettingData::ofDeclaration($declaration, $value, $stored !== null);
    }
}
