<?php

declare(strict_types=1);

namespace Tests\Fixtures\IdRelationValidator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bulb that holds a room by its relation, and a fitting, a spare room and an actor without one.
 *
 * @property string $id
 * @property string $room_id
 * @property string $fitting_id
 * @property string|null $spare_room_id
 * @property string $actor_id
 * @property string $writer_id
 */
final class Bulb extends Model
{
    /**
     * The room the bulb hangs in.
     *
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
