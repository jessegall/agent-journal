<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use Illuminate\Container\Container;

/**
 * Reads which actors look at the pages of the journal, so nothing is sent to a page for one that opens none.
 */
final readonly class PageViewerReader
{
    /**
     * Those among the actors that look at pages, by their ids.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function idsAmong(array $actorIds): array
    {
        $viewers = Container::getInstance()->make(UserReader::class)->among($actorIds);

        return array_map(static fn (Actor $viewer): string => $viewer->actorId(), $viewers);
    }
}
