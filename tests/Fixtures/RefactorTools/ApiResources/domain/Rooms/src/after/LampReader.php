<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources\domain\Rooms\src;

use Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src\Lamp;
use Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src\LampResource;
use Tests\Fixtures\RefactorTools\ApiResources\domain\Lamps\src\LampsApi;

/**
 * Reads lamps from another domain through their API.
 */
final readonly class LampReader
{
    public function __construct(private LampsApi $lamps) {}

    /**
     * The owner of the brightest lamp.
     */
    public function brightestOwner(): string
    {
        return $this->ownerOf($this->lamps->brightest());
    }

    /**
     * Whether the brightest lamp burns.
     */
    public function isBrightestLit(): bool
    {
        return $this->lamps->brightest()->isLit();
    }

    /**
     * The brightest lamp as it is sent out.
     */
    public function brightest(): LampResource
    {
        return $this->lamps->brightest()->asResource();
    }

    /**
     * The owner of the lamp.
     *
     * @param  Lamp  $lamp
     * @return string
     */
    private function ownerOf(Lamp $lamp): string
    {
        return $lamp->owner_id;
    }
}
