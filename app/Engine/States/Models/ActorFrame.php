<?php

declare(strict_types=1);

namespace App\Engine\States\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\States\Resources\ActorFrameResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * One frame of an actor's stack: the state's stored name and its own values, the lowest depth at the bottom.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $depth
 * @property string $type
 * @property array<array-key, mixed> $data
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofTypes(list<string> $types)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> topFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 *
 * @mixin \Eloquent
 */
#[Table('actor_frames')]
final class ActorFrame extends RootModel
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['data' => 'array'];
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

    // ----------[ Getters ]----------

    public function asResource(): ActorFrameResource
    {
        return ActorFrameResource::from($this);
    }

    // ----------[ Internals ]----------
    /**
     * Creates the frame at a depth of the actor's stack.
     *
     * @param  array<string, mixed>  $data
     * @return self
     */
    private static function createAt(Actor $actor, int $depth, string $type, array $data): self
    {
        $frame = new self();
        $frame->actor_id = $actor->getKey();
        $frame->depth = $depth;
        $frame->type = $type;
        $frame->data = $data;
        $frame->save();

        return $frame;
    }

    // ----------[ Queries ]----------
    /**
     * A frame on top of the actor's stack.
     *
     * @param  array<string, mixed>  $data
     * @return self
     */
    public static function pushOn(Actor $actor, string $type, array $data): self
    {
        $top = self::query()->ofActor($actor->getKey())->max('depth');

        return self::createAt($actor, is_int($top) ? $top + 1 : 0, $type, $data);
    }

    /**
     * A frame below every frame of the actor's stack, for a root it was missing.
     *
     * @param  array<string, mixed>  $data
     * @return self
     */
    public static function pushUnder(Actor $actor, string $type, array $data): self
    {
        $bottom = self::query()->ofActor($actor->getKey())->min('depth');

        return self::createAt($actor, is_int($bottom) ? $bottom - 1 : 0, $type, $data);
    }

    /**
     * The actor's frames, top first.
     *
     * @return list<self>
     */
    public static function stackOf(Actor $actor): array
    {
        return array_values(self::query()->ofActor($actor->getKey())->topFirst()->get()->all());
    }

    /**
     * The actors whose stacks hold a state of these names.
     *
     * @param  list<string>  $types
     * @return list<string>
     */
    public static function actorIdsHolding(array $types): array
    {
        return array_values(self::query()->ofTypes($types)->distinct()->pluck('actor_id')->all());
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the frames to those of the actor.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the frames to those of these state types.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $types
     */
    #[Scope]
    protected function ofTypes(Builder $query, array $types): void
    {
        $query->whereIn('type', $types);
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
