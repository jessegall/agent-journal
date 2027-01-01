<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tags\Models\Tag;

/**
 * Reads which names are no tag yet for an actor.
 */
final readonly class KnownTagReader
{
    /**
     * The names of which the actor finds no tag, in their order.
     *
     * @param  list<string>  $names
     * @param  Actor  $actor
     * @return list<string>
     */
    public function newNamesAmong(array $names, Actor $actor): array
    {
        $newNames = [];

        foreach ($names as $name) {
            if (Tag::query()->shownTo($actor)->named($name)->doesntExist()) {
                $newNames[] = $name;
            }
        }

        return $newNames;
    }
}
