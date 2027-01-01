<?php

declare(strict_types=1);

namespace Domain\Tags\Commands\TagRecords;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tags\Data\AddedTagsData;
use Domain\Tags\Data\CreateTagData;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\KnownTagReader;
use Domain\Tags\Support\TaggableRecordReader;
use Domain\Tags\Support\UntaggedRecordReader;

#[Handles(TagRecordsCommand::class)]
final readonly class TagRecordsHandler extends CommandHandler
{
    public function __construct(
        private TaggableRecordReader $records,
        private UntaggedRecordReader $untagged,
        private KnownTagReader $known,
    ) {}

    /**
     * Puts the tags on the records the actor finds.
     */
    public function handle(Actor $actor, TagRecordsData $data): AddedTagsData
    {
        $records = $this->records->recordsOf($data->records, $actor);
        $newTags = $this->known->newNamesAmong($data->names, $actor);

        Tag::createNew($actor, $newTags, isCloseAllowed: $data->isNew);

        $tags = [];

        foreach ($data->names as $name) {
            $tag = self::tagNamed($name, $actor);
            $untagged = $this->untagged->recordsWithout($tag->asResource(), $records);

            $tag->putOn($untagged, $actor);

            $tags[] = $tag->name;
        }

        return AddedTagsData::from([
            'tags' => $tags,
            'newTags' => $newTags,
        ]);
    }

    /**
     * The tag with the name, made when there is none.
     */
    private static function tagNamed(string $name, Actor $actor): Tag
    {
        return Tag::query()->named($name)->option()
            ->getOrCall(static fn (): Tag => Tag::create($actor, CreateTagData::new($name)));
    }
}
