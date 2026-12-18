<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Events\ScriptStoreValueDeleted;
use Domain\Scripts\Events\ScriptStoreValueSet;
use Domain\Scripts\Models\Concerns\Api\ScriptStoreValueRelationApi;
use Domain\Scripts\Resources\ScriptStoreValueResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A value a script keeps between its runs: for the script and an actor, or for the script alone, under its name.
 *
 * @property string $id
 * @property string $script_id
 * @property string $actor_id
 * @property string $name
 * @property StoreValueData $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Script $script
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> keptForActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> of(string $scriptId, string $actorId, string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sharedNamed(list<string> $names)
 *
 * @mixin \Eloquent
 */
#[Table('script_store_values')]
final class ScriptStoreValue extends RootModel
{
    use BelongsToOneActor;
    use ScriptStoreValueRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'script_id' => '',
        'actor_id' => '',
    ];

    /**
     * {@inheritDoc}
     *
     * @column value \Domain\Scripts\Data\StoreValueData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'value' => StoreValueData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The first value of a store, for the script and for the actor when the store keeps one for each of them.
     *
     * @param  Option<Script>  $script
     * @param  Option<Actor>  $actor
     * @param  SetScriptStoreValueData  $data
     * @return self
     */
    public static function create(Option $script, Option $actor, SetScriptStoreValueData $data): self
    {
        $storeValue = new self();

        $storeValue->fillFromData($data);

        $storeValue->script_id = $script->map(static fn (Script $found): string => $found->id)->getOrElse('');
        $storeValue->actor_id = $actor->map(static fn (Actor $found): string => $found->getKey())->getOrElse('');

        $storeValue->save();

        $storeValue->raise(new ScriptStoreValueSet($storeValue->script_id, $storeValue->id));

        return $storeValue;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the store its new value.
     */
    public function updateWith(SetScriptStoreValueData $data): void
    {
        $this->fillFromData($data);

        $this->save();
        $this->raise(new ScriptStoreValueSet($this->script_id, $this->id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ScriptStoreValueDeleted($this->script_id, $this->id));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The script of the script store value.
     *
     * @return BelongsTo<Script, $this>
     */
    public function script(): BelongsTo
    {
        return $this->belongsTo(Script::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScriptStoreValueResource
    {
        return ScriptStoreValueResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the values kept for the actor, by every script.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function keptForActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Keeps the shared values, those of no script and no actor, kept under one of the names.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $names
     */
    #[Scope]
    protected function sharedNamed(Builder $query, array $names): void
    {
        $query->where('script_id', '')->where('actor_id', '')->whereIn('name', $names);
    }

    /**
     * Keeps the value of a store of the script, for the actor or, given empty, for the script alone, under the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $scriptId
     * @param  string  $actorId
     * @param  string  $name
     */
    #[Scope]
    protected function of(Builder $query, string $scriptId, string $actorId, string $name): void
    {
        $query->where('script_id', $scriptId)->where('actor_id', $actorId)->where('name', $name);
    }
}
