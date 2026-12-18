<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiOrFails;

use App\Engine\Options\Option;

/**
 * The API of the lamps.
 */
final readonly class LampsApi
{
    /**
     * The lamp of the room, if it has one.
     *
     * @return Option<Lamp>
     */
    public function forRoom(Room $room): Option
    {
        return Lamp::query()->forRoom($room)->option();
    }
    /**
     * The record forRoom() finds; refused as not found when there is none.
     */
    public function forRoomOrFail(Room $room): Lamp
    {
        return Lamp::query()->forRoom($room)->firstOrFail();
    }
}
