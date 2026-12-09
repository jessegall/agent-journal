<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelResources\Support;

use Tests\Fixtures\ModelResources\Models\Lamp;
use Tests\Fixtures\ModelResources\Resources\LampResource;

/**
 * Shows lamps: it builds their resources itself, twice, where only the lamp may, and once asks the lamp.
 */
final class LampShowcase
{
    public function built(): LampResource
    {
        return new LampResource('lamp');
    }

    public function filled(): LampResource
    {
        return LampResource::from(['id' => 'lamp']);
    }

    public function madeByLamp(Lamp $lamp): LampResource
    {
        return $lamp->asResource();
    }
}
