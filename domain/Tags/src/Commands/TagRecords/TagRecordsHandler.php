<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\TagRecords;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TaggableRecordReader;

#[Handles(TagRecordsCommand::class)]
final readonly class TagRecordsHandler extends CommandHandler
{
    public function __construct(private TaggableRecordReader $records) {}

    /**
     * Puts the tag on the records the actor finds.
     */
    public function handle(Actor $actor, TagRecordsData $data): Tag
    {
        $records = $this->records->recordsOf($data->records, $actor);
        $tag = Tag::named($actor, $data->name);

        $tag->putOn($records, $actor);

        return $tag;
    }
}
