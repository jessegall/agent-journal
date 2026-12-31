<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Chat\Contracts\WrittenPlaceSource;
use Domain\Chat\Data\WrittenPlaceData;

/**
 * Reads the places the text of a message names, from every domain that names some.
 */
final readonly class WrittenPlaceReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The places of the text.
     *
     * @param  string  $body
     * @return list<WrittenPlaceData>
     */
    public function placesIn(string $body): array
    {
        $places = [];

        foreach ($this->journal->extensions()->implementing(WrittenPlaceSource::class)->make() as $source) {
            $places = [...$places, ...$source->placesIn($body)];
        }

        return $places;
    }
}
