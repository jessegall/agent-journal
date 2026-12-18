<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ApiResources;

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
        $lamp = $this->lamps->brightest();

        return $lamp->owner_id;
    }
}
