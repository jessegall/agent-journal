<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
 * @property ClearableOption<string> $script_id
 * @property ClearableOption<string> $actor_id
 * @property string $name
 * @property StoreValueData $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Script|null $script
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> keptForActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChanged(int $most)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> of(string $name, \App\Engine\Options\Option<string> $scriptId, \App\Engine\Options\Option<string> $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sharedNamed(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> visibleTo(\App\Engine\Actors\Contracts\Actor $actor)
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
        'script_id' => Option::NONE,
        'actor_id' => Option::NONE,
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
            'script_id' => ClearableOption::class,
            'actor_id' => ClearableOption::class,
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

        $storeValue->setScript($script);

        foreach ($actor as $found) {
            $storeValue->setActor($found);
        }

        $storeValue->save();

        $storeValue->raise($storeValue->setEvent());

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
        $this->raise($this->setEvent());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(
            new ScriptStoreValueDeleted($this->id, $this->script_id, $this->actor_id, $this->sharedStoreName()),
        );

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
     * Keeps the values the actor may see: those kept for nobody, those of its user and of that user's agents, and all of
     * them for an owner of the journal.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        if (app(JournalOwners::class)->includes($actor)) {
            return;
        }

        $actorIds = app(ActorUserReader::class)->idsBeside($actor);

        $query->where(
            static fn (Builder $values) => $values->whereNull('actor_id')->orWhereIn('actor_id', $actorIds),
        );
    }

    /**
     * Limits the values to those that changed last, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  int  $most
     */
    #[Scope]
    protected function lastChanged(Builder $query, int $most): void
    {
        $query->latest('updated_at')->latest('id')->limit($most);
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
        $query->whereNull('script_id')->whereNull('actor_id')->whereIn('name', $names);
    }

    /**
     * Keeps the value kept under the name for the script and the actor, each left out where the store has none.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     * @param  Option<string>  $scriptId
     * @param  Option<string>  $actorId
     */
    #[Scope]
    protected function of(
        Builder $query,
        string $name,
        Option $scriptId = new None(),
        Option $actorId = new None(),
    ): void {
        $scriptIdValue = $scriptId->getOrElse(null);
        $actorIdValue = $actorId->getOrElse(null);

        $query->where('script_id', $scriptIdValue)->where('actor_id', $actorIdValue)->where('name', $name);
    }

    // ----------[ Internals ]----------

    /**
     * The event that the value changed.
     */
    private function setEvent(): ScriptStoreValueSet
    {
        return new ScriptStoreValueSet($this->id, $this->script_id, $this->actor_id, $this->sharedStoreName());
    }

    /**
     * The name of a value every script shares; none for one of a script or an actor.
     *
     * @return Option<string>
     */
    private function sharedStoreName(): Option
    {
        if ($this->script_id->isDefined() || $this->actor_id->isDefined()) {
            return new None();
        }

        return new Some($this->name);
    }
}
