<?php

declare(strict_types=1);

namespace Tests\Fixtures\LinkAssignments;

use Illuminate\Database\Eloquent\Model;

/**
 * The setters of the lamp's room, its desk and its shelf.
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

    public function assignDesk(Model $desk): void
    {
        $this->setAttribute('desk_id', $desk->getKey());

        $this->save();
    }

    public function assignShelf(Model $shelf): void
    {
        $this->setAttribute('shelf_id', $shelf->getKey());

        $this->save();
    }
}
