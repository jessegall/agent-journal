<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources\domain\Rooms\src;

use Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src\Lamp;
use Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src\LampResource;

/**
 * The rooms domain as other domains reach it, an API through its own contract.
 */
final class RoomLampsApi implements Contracts\RoomLampsApi
{
    /**
     * The brightest lamp of the rooms.
     */
    public function brightest(): LampResource
    {
        return Lamp::query()->firstOrFail()->asResource();
    }
}
