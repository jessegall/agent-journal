<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdRelations\Houses\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tests\Fixtures\RefactorTools\IdRelations\Models;
use Tests\Fixtures\RefactorTools\IdRelations\Rooms\Room;

/**
 * A curtain that names another class called Room, so the room it hangs in is named by its namespace.
 *
 * @property string $id
 * @property string $room_id
 */
final class Curtain extends Model
{
    /**
     * Whether the curtain fits the room's window.
     */
    public function fits(Room $room): bool
    {
        return $room->width > 0;
    }

    // ----------[ Relations ]----------

    /**
     * The room of the curtain.
     *
     * @return BelongsTo<Models\Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Models\Room::class);
    }
}
