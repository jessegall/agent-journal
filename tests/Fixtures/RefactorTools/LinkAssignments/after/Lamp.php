<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LinkAssignments;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A model that links its room under a name of its own; the method that also sets a column keeps its name.
 */
final class Lamp extends Model
{
    use LampRoomApi {
        assignRoom as private __assignRoom;
    }

    /**
     * Puts the lamp in the room.
     */
    public function assignRoom(Model $room): void
    {
        $this->assertMovable();
        $this->__assignRoom($room);
        $this->raise(new LampMoved());
    }

    /**
     * Puts the lamp in the room, switched on.
     */
    public function lightIn(Model $room): void
    {
        $this->setRoom($room);

        $this->is_lit = true;

        $this->save();
        $this->raise(new LampMoved());
    }

    /**
     * The lamp's room.
     *
     * @return BelongsTo<Model, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Model::class);
    }
}
