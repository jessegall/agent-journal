<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ModelSetCalls;

use Illuminate\Database\Eloquent\Model;

/**
 * A model that links its room through the saving setter, once with a save after it and once without; the plain setter
 * is left.
 */
final class Lamp extends Model
{
    public function moveTo(Model $room): void
    {
        $this->setRoom($room);
        $this->save();
    }

    public function lendTo(Model $room): void
    {
        $this->setRoom($room);

        $this->save();
    }

    public function placeIn(Model $room): void
    {
        $this->setRoom($room);

        $this->save();
    }

    protected function assignRoom(Model $room): void
    {
        $this->setRoom($room);

        $this->save();
    }

    protected function setRoom(Model $room): void
    {
        $this->setAttribute('room_id', $room->getKey());
    }
}
