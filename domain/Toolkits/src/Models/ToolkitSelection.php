<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\RootModel;
use Domain\Toolkits\Models\Concerns\Api\ToolkitSelectionRelationApi;
use Domain\Toolkits\Resources\ToolkitSelectionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * What one profile chose from the catalogue: the version of the choice it applied and the keys that choice reaches, a
 * draft being edited, and every Save as a numbered choice. It stays, retired, when the profile is deleted.
 *
 * @property string $id
 * @property string $profile_id
 * @property int $version
 * @property int $applied_version
 * @property list<string> $applied_keys
 * @property Option<string> $draft
 * @property Option<string> $draft_actor_id
 * @property Option<string> $draft_at
 * @property Option<string> $last_provider
 * @property Option<string> $retired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ToolkitChoice> $choices
 * @property-read int|null $choices_count
 * @property-read ToolkitChoice|null $latestChoice
 *
 * @method static \App\Engine\Domains\ModelQuery<static> active()
 * @method static \App\Engine\Domains\ModelQuery<static> forProfile(string $profileId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> orderedByProfile()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usingKey(string $key)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_selections')]
final class ToolkitSelection extends RootModel
{
    use ToolkitSelectionRelationApi;

    /**
     * @var array<string, int|string>
     */
    protected $attributes = [
        'version' => 0,
        'applied_version' => 0,
        'applied_keys' => '[]',
    ];

    /**
     * @column applied_keys list<string>
     * @column draft \PhpOption\Option<string>
     * @column draft_actor_id \PhpOption\Option<string>
     * @column draft_at \PhpOption\Option<string>
     * @column last_provider \PhpOption\Option<string>
     * @column retired_at \PhpOption\Option<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'applied_version' => 'integer',
            'applied_keys' => 'array',
            'draft' => OptionCast::class,
            'draft_actor_id' => OptionCast::class,
            'draft_at' => OptionCast::class,
            'last_provider' => OptionCast::class,
            'retired_at' => OptionCast::class,
        ];
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitSelectionResource
    {
        return ToolkitSelectionResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * Every Save of the selection, the first one included.
     *
     * @return HasMany<ToolkitChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(ToolkitChoice::class);
    }

    /**
     * The choice of the number, when the selection saved it.
     *
     * @return HasMany<ToolkitChoice, $this>
     */
    public function choicesNumbered(int $number): HasMany
    {
        return $this->choices()->where('number', $number);
    }

    /**
     * The selection's newest choice.
     *
     * @return HasOne<ToolkitChoice, $this>
     */
    public function latestChoice(): HasOne
    {
        return $this->hasOne(ToolkitChoice::class)->ofMany('number', 'max');
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the selections to the one of the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forProfile(Builder $query, string $profileId): void
    {
        $query->where('profile_id', $profileId);
    }

    /**
     * Limits the selections to those not retired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    /**
     * Limits the selections to those whose applied choice reaches the key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function usingKey(Builder $query, string $key): void
    {
        $query->whereJsonContains('applied_keys', $key);
    }

    /**
     * Orders the selections by profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedByProfile(Builder $query): void
    {
        $query->orderBy('profile_id');
    }
}
