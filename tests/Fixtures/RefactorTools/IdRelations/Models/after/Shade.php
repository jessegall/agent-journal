<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\IdRelations\Models;

use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\RefactorTools\IdRelations\Rooms\Room;

/**
 * A shade of a lamp beside the room it holds, which names another class called Room, so its room_id is left for a hand
 * fix.
 *
 * @property string $id
 * @property string $room_id
 */
final class Shade extends Model
{
    /**
     * The colour of the room the shade was made for.
     */
    public function colourOf(Room $room): string
    {
        return $room->colour;
    }
}
