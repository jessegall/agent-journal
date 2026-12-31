<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\WrittenPlaceData;

/**
 * Names the lines of a message that stand for a place elsewhere, each with the link a chat draws in their place.
 */
interface WrittenPlaceSource
{
    /**
     * The places the text names; empty when it names none.
     *
     * @param  string  $body
     * @return list<WrittenPlaceData>
     */
    public function placesIn(string $body): array;
}
