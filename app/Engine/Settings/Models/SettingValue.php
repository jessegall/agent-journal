<?php

declare(strict_types=1);

namespace App\Engine\Settings\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Exceptions\SettingRefused;
use App\Engine\Settings\Resources\SettingValueResource;
use App\Engine\Settings\SettingBounds;
use App\Engine\Settings\SettingDeclaration;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The value a user gave a setting: the engine's own root.
 *
 * @property string $id
 * @property string $key
 * @property string|int|bool|list<int> $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withKey(string $key)
 *
 * @mixin \Eloquent
 */
#[Table('setting_values')]
final class SettingValue extends RootModel
{
    /**
     * The value is stored as JSON.
     *
     * @column value string|int|bool|list<int>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    // ----------[ Constructors ]----------

    /**
     * Gives the declared setting this value, in place of its default or an earlier value.
     */
    public static function store(
        SettingDeclaration $declaration,
        string|int|bool $value,
        SettingBounds $bounds = new SettingBounds(),
    ): self {
        $typed = $declaration->type->valueFrom($value);

        self::assertTypeOf($declaration, $typed);

        if (is_int($typed)) {
            $bounds->assertHolds($typed);
        }

        $stored = self::query()->withKey($declaration->key)->firstOrNew();

        $stored->key = $declaration->key;
        $stored->value = $typed;

        $stored->save();

        $stored->raise(new SettingUpdated($declaration->key));

        return $stored;
    }

    // ----------[ Mutations ]----------

    /**
     * Removes the setting's stored value, so its default answers again; refused when that default is out of bounds.
     *
     * @param  string  $key
     * @param  SettingBounds  $bounds
     * @param  Option<int>  $default  the number that holds once the value is gone
     * @return void
     */
    public static function reset(
        string $key,
        SettingBounds $bounds = new SettingBounds(),
        Option $default = new None(),
    ): void {
        foreach ($default as $number) {
            $bounds->assertHolds($number);
        }

        self::query()->withKey($key)->delete();
    }

    // ----------[ Getters ]----------

    /**
     * The value as text: a list of numbers joined by commas.
     */
    public function text(): string
    {
        if (is_array($this->value)) {
            return implode(',', $this->value);
        }

        return (string) $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SettingValueResource
    {
        return SettingValueResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a value that is not of the type the setting declares.
     *
     * @param  SettingDeclaration  $declaration
     * @param  string|int|bool|list<int>  $value
     * @return void
     */
    private static function assertTypeOf(SettingDeclaration $declaration, string|int|bool|array $value): void
    {
        if (! $declaration->accepts($value)) {
            throw SettingRefused::wrongType($declaration->key, $declaration->type->value);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the stored values to the one of the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function withKey(Builder $query, string $key): void
    {
        $query->where('key', $key);
    }
}
