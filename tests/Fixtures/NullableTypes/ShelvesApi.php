<?php

declare(strict_types=1);

namespace Tests\Fixtures\NullableTypes;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;

/**
 * The shelves as another domain reads them.
 */
final readonly class ShelvesApi implements DomainApi
{
    /**
     * The name of a shelf in a colour, when one is given.
     *
     * @param  string|Option<string>|null  $colour
     */
    public function nameIn(string|Option|null $colour = null): string
    {
        return Option::ensure($colour)->getOrElse('plain');
    }

    /**
     * The name of a shelf in a room.
     */
    public function nameInRoom(string|null $room): string
    {
        return $room ?? 'hall';
    }
}
