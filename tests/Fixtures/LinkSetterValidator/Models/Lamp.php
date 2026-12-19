<?php

declare(strict_types=1);

namespace Tests\Fixtures\LinkSetterValidator\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\Resource;

/**
 * A lamp that links its room and its actor, and keeps the number of a shelf it holds no relation to.
 *
 * @property string $id
 * @property string $room_id
 * @property string $actor_id
 * @property string $shelf_id
 */
final class Lamp extends RootModel
{
    use BelongsToOneActor;

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * A new lamp in the room, of the actor, on the shelf.
     */
    public static function create(Room $room, Actor $actor, Room $shelf, string $roomId): self
    {
        $lamp = new self();
        $lamp->room_id = $room->id;
        $lamp->actor_id = $actor->actorId();
        $lamp->shelf_id = $shelf->id;
        $lamp->room_id = $roomId;
        $lamp->save();

        return $lamp;
    }

    /**
     * Moves the lamp to the room.
     */
    public function moveTo(Room $room): void
    {
        $this->room_id = $room->id;
        $this->save();
    }

    public function asResource(): Resource
    {
        return LampResource::from($this);
    }
}
