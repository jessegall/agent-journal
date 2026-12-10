<?php

declare(strict_types=1);

namespace App\Engine\Settings\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Resources\SettingValueResource;
use App\Engine\Settings\SettingDeclaration;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The value a person gave a setting: the engine's own root.
 *
 * @property string $id
 * @property string $key
 * @property string|int|bool $value
 */
#[Table('setting_values')]
final class SettingValue extends RootModel
{
    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    // ----------[ Getters ]----------

    public function asResource(): SettingValueResource
    {
        return SettingValueResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a value that is not of the type the setting declares.
     */
    private static function assertTypeOf(SettingDeclaration $declaration, string|int|bool $value): void
    {
        if (! $declaration->type->accepts($value)) {
            throw SettingRefused::wrongType($declaration->key, $declaration->type->value);
        }
    }

    // ----------[ Queries ]----------

    /**
     * Gives the declared setting this value, in place of its default or an earlier value.
     */
    public static function store(SettingDeclaration $declaration, string|int|bool $value): self
    {
        $typed = $declaration->type->valueFrom($value);
        self::assertTypeOf($declaration, $typed);

        $stored = self::query()->withKey($declaration->key)->first() ?? new self();
        $stored->key = $declaration->key;
        $stored->value = $typed;
        $stored->save();

        return $stored;
    }

    /**
     * Removes the setting's stored value, so its default answers again.
     */
    public static function reset(string $key): void
    {
        self::query()->withKey($key)->delete();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the stored values to the one of the key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withKey(Builder $query, string $key): void
    {
        $query->where('key', $key);
    }
}
