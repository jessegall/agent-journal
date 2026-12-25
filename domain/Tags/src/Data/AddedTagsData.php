<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Data\JournalData;

/**
 * The tags that were put on records, by their names, and which of them are new to the actor.
 */
final class AddedTagsData extends JournalData
{
    /**
     * @param  list<string>  $tags
     * @param  list<string>  $newTags
     */
    public function __construct(
        public readonly array $tags,
        public readonly array $newTags,
    ) {}
}
