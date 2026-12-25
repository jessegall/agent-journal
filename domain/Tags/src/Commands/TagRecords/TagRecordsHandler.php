<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\TagRecords;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TaggableRecordReader;
use Domain\Tags\Support\UntaggedRecordReader;

#[Handles(TagRecordsCommand::class)]
final readonly class TagRecordsHandler extends CommandHandler
{
    public function __construct(private TaggableRecordReader $records, private UntaggedRecordReader $untagged) {}

    /**
     * Puts the tag on the records the actor finds.
     */
    public function handle(Actor $actor, TagRecordsData $data): Tag
    {
        $records = $this->records->recordsOf($data->records, $actor);

        $tag = Tag::query()->named($data->name)->option()
            ->getOrCall(static fn (): Tag => Tag::create($actor, $data));

        $untagged = $this->untagged->recordsWithout($tag->asResource(), $records);

        $tag->putOn($untagged, $actor);

        return $tag;
    }
}
