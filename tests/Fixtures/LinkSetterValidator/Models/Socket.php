<?php

declare(strict_types=1);

namespace Tests\Fixtures\LinkSetterValidator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A socket of the engine, whose relations get no setters.
 *
 * @property string $room_id
 */
final class Socket extends Model
{
    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Moves the socket to the room.
     */
    public function moveTo(Room $room): void
    {
        $this->room_id = $room->id;
    }
}
