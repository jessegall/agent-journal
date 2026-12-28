<?php

declare(strict_types=1);

namespace App\Engine\States\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Dto\FramePosition;
use App\Engine\States\Models\Concerns\Api\ActorFrameRelationApi;
use App\Engine\States\Resources\ActorFrameResource;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Carbon;
use Override;

/**
 * One frame of an actor's stack: the state's stored name and its own values, the lowest depth at the bottom.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $depth
 * @property string $type
 * @property array<string, mixed> $data
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $parent_id
 * @property-read ActorFrame|null $parent
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forActors(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> topFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> unchangedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutCleared()
 *
 * @mixin \Eloquent
 */
#[Table('actor_frames')]
final class ActorFrame extends RootModel
{
    use ActorFrameRelationApi;
    use BelongsToOneActor;

    /**
     * The type of the one frame of a stack that was cleared. It is the name of no state.
     */
    public const string CLEARED = 'states.cleared';

    /**
     * @column data array<string, mixed>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'parent_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A frame on top of the actor's stack, with the frame that yielded it when there is one.
     *
     * @param  Actor  $actor
     * @param  FramePosition  $position  the depth above the top frame
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @param  Option<self>  $parent
     * @return self
     */
    public static function pushOn(
        Actor $actor,
        FramePosition $position,
        string $type,
        array $data,
        Option $parent = new None(),
    ): self {
        return self::createAt($actor, $position->depth, $type, $data, $parent);
    }

    /**
     * A frame below every frame of the actor's stack, for a root it was missing.
     *
     * @param  Actor  $actor
     * @param  FramePosition  $position  the depth below the bottom frame
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @return self
     */
    public static function pushUnder(Actor $actor, FramePosition $position, string $type, array $data): self
    {
        return self::createAt($actor, $position->depth, $type, $data);
    }

    /**
     * The only frame of a stack that was cleared.
     */
    public static function markCleared(Actor $actor): self
    {
        return self::createAt($actor, 0, self::CLEARED, []);
    }

    // ----------[ Mutations ]----------

    /**
     * Saves the frame's data.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveData(array $data): void
    {
        $this->data = $data;

        $this->save();
    }

    /**
     * Adds to a number in the frame's data as it stands in the database, so two that count at once both count.
     */
    public function countUp(string $name, int $by): void
    {
        if ($by === 0) {
            return;
        }

        $sum = new Expression("to_jsonb((data->>'{$name}')::int + {$by})");

        self::query()->whereKey($this->id)->update(["data->{$name}" => $sum]);
    }

    // ----------[ Relations ]----------

    /**
     * The frame that yielded this one, when there is one.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether it is the frame of a stack that was cleared.
     */
    public function isCleared(): bool
    {
        return $this->type === self::CLEARED;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ActorFrameResource
    {
        return ActorFrameResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Creates the frame at a depth of the actor's stack, with the frame that yielded it when there is one.
     *
     * @param  Actor  $actor
     * @param  int  $depth
     * @param  string  $type
     * @param  array<string, mixed>  $data
     * @param  Option<self>  $parent
     * @return self
     */
    private static function createAt(
        Actor $actor,
        int $depth,
        string $type,
        array $data,
        Option $parent = new None(),
    ): self {
        $frame = new self();

        $frame->setActor($actor);

        $frame->setParent($parent);

        $frame->depth = $depth;
        $frame->type = $type;
        $frame->data = $data;

        $frame->save();

        return $frame;
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the frames to those of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the frames to the actors in the list.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActors(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the frames to those of these state types.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $types
     */
    #[Scope]
    protected function forTypes(Builder $query, array $types): void
    {
        $query->whereIn('type', $types);
    }

    /**
     * Limits the frames to the stacks of which none changed since the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function unchangedSince(Builder $query, CarbonInterface $time): void
    {
        $changed = self::query()->where('updated_at', '>', $time)->select('actor_id');

        $query->whereNotIn('actor_id', $changed);
    }

    /**
     * Leaves out the frames that say a stack was cleared.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutCleared(Builder $query): void
    {
        $query->where('type', '!=', self::CLEARED);
    }

    /**
     * Orders the frames from the top of the stack down.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function topFirst(Builder $query): void
    {
        $query->orderByDesc('depth');
    }
}
