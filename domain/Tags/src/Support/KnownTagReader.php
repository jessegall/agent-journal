<?php

declare(strict_types=1);

namespace Domain\Tags\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;

/**
 * Reads which names are no tag yet for an actor, and refuses one that is close to a tag the actor finds.
 */
final readonly class KnownTagReader
{
    /**
     * The names of which the actor finds no tag, in their order.
     *
     * @param  TagRecordsData  $data
     * @param  Actor  $actor
     * @return list<string>
     */
    public function newNamesAmong(TagRecordsData $data, Actor $actor): array
    {
        $newNames = [];

        foreach ($data->names as $name) {
            if (Tag::query()->shownTo($actor)->named($name)->doesntExist()) {
                $newNames[] = $name;
            }
        }

        if (! $data->isNew) {
            self::assertNoneClose($newNames, $actor);
        }

        return $newNames;
    }

    /**
     * Refuses a name that is another form of the name of a tag the actor finds.
     *
     * @param  list<string>  $names
     * @param  Actor  $actor
     */
    private static function assertNoneClose(array $names, Actor $actor): void
    {
        foreach ($names as $name) {
            foreach (Tag::query()->mostUsedFirst($actor)->closeTo($name)->limit(1)->get() as $tag) {
                throw TagRefused::closeTo($tag->name, (int) $tag->tagged_records_count);
            }
        }
    }
}
