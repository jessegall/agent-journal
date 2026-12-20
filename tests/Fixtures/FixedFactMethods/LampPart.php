<?php

declare(strict_types=1);

namespace Tests\Fixtures\FixedFactMethods;

/**
 * A part of a lamp, which asks each class for a fact about itself and the object for what it needs to work out.
 */
interface LampPart
{
    /**
     * The title of the part.
     */
    public static function title(): string;

    /**
     * The part that fits the room.
     */
    public static function forRoom(string $room): self;

    /**
     * How long it has burned.
     */
    public function hours(): int;
}
