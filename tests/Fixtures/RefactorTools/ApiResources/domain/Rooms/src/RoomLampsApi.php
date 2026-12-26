<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources\domain\Rooms\src;

use Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src\Lamp;

/**
 * The rooms domain as other domains reach it, an API through its own contract.
 */
final class RoomLampsApi implements Contracts\RoomLampsApi
{
    /**
     * The brightest lamp of the rooms.
     */
    public function brightest(): Lamp
    {
        return Lamp::query()->firstOrFail();
    }
}
