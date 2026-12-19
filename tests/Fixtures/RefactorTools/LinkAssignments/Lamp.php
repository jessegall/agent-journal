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
    use LampRoomApi;

    /**
     * Puts the lamp in the room.
     */
    public function moveTo(Model $room): void
    {
        $this->assertMovable();

        $this->setRoom($room);
        $this->save();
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
