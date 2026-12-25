<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\UntagRecords;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TaggableRecordReader;

#[Handles(UntagRecordsCommand::class)]
final readonly class UntagRecordsHandler extends CommandHandler
{
    public function __construct(private TaggableRecordReader $records) {}

    /**
     * Takes the tags off the records the actor finds.
     */
    public function handle(Actor $actor, UntagRecordsData $data): void
    {
        $records = $this->records->recordsOf($data->records, $actor);

        foreach ($data->names as $name) {
            $tag = Tag::query()->shownTo($actor)->named($name)->option()->getOrThrow(TagRefused::unknown($name));

            $tag->removeFrom($records);
        }
    }
}
