<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\Resources\SettingResource;

/**
 * The value of every declared setting: what a person gave it, or its default.
 */
final readonly class Settings
{
    public function __construct(private SettingDeclarations $declarations) {}

    /**
     * The value of the setting, its default when none is stored.
     */
    public function valueOf(string $key): string|int|bool
    {
        $declaration = $this->declarations->find($key)->getOrThrow(SettingRefused::undeclared($key));

        return $this->resourceOf($declaration)->value;
    }

    /**
     * Every declared setting with its value.
     *
     * @return list<SettingResource>
     */
    public function all(): array
    {
        return array_values(array_map($this->resourceOf(...), $this->declarations->all()));
    }

    /**
     * The setting with its stored value, or its default when none is stored.
     */
    private function resourceOf(SettingDeclaration $declaration): SettingResource
    {
        $stored = SettingValue::query()->withKey($declaration->key)->first();
        $value = $stored === null ? $declaration->default : $stored->value;

        return new SettingResource(
            $declaration->key,
            $declaration->label,
            $declaration->type,
            $value,
            $declaration->default,
            $stored !== null,
        );
    }
}
