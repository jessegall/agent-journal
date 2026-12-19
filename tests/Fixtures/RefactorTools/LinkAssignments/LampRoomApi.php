<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\LinkAssignments;

use Illuminate\Database\Eloquent\Model;

/**
 * The setters of the lamp's room.
 */
trait LampRoomApi
{
    protected function setRoom(Model $room): void
    {
        $this->setAttribute('room_id', $room->getKey());
    }

    public function assignRoom(Model $room): void
    {
        $this->setRoom($room);

        $this->save();
    }
}
