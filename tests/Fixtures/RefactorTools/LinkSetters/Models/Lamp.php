<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LinkSetters\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\Resource;

/**
 * A lamp that links its room, its actor and the room it was lent from, if any, also from an Option of the room.
 *
 * @property string $id
 * @property string $room_id
 * @property string $actor_id
 * @property string|null $lent_from_id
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
     * @return BelongsTo<Room, $this>
     */
    public function lentFrom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'lent_from_id');
    }

    /**
     * A new lamp in the room, of the actor, lent from the other room.
     */
    public static function create(Room $room, Actor $actor, Room $lender, string $roomId): self
    {
        $lamp = new self();
        $lamp->room_id = $room->id;
        $lamp->actor_id = $actor->actorId();
        $lamp->lent_from_id = $lender->id;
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

    /**
     * Lends the lamp from the room, if one is given.
     *
     * @param  Option<Room>  $lender
     */
    public function lendFrom(Option $lender): void
    {
        $this->lent_from_id = $lender->map(self::roomIdOf(...))->getOrElse(null);
    }

    public function asResource(): Resource
    {
        return LampResource::from($this);
    }

    /**
     * The id of the room.
     */
    private static function roomIdOf(Room $room): string
    {
        return $room->id;
    }
}
