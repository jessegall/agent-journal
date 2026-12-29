<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\Tags\Commands\DeleteTag\DeleteTagCommand;
use Domain\Tags\Commands\JoinTags\JoinTagsCommand;
use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Data\CreateTagData;
use Domain\Tags\Data\JoinTagsData;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tags\Models\Tag;
use Generator;

/**
 * Makes what happens to the tag of a page happen.
 */
trait MakesTagPageEvents
{
    /**
     * The tag gets another name, a record and loses it again, and another tag is joined into it and one deleted.
     *
     * @return Generator<int, string>
     */
    private function tagPageEvents(string $tagId): Generator
    {
        $this->dispatch(new RenameTagCommand($tagId, CreateTagData::new("renamed {$this->made}")));

        yield 'a tag gets another name';

        $record = "task:{$this->task()}";
        $name = Tag::query()->findOrFail($tagId)->name;

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$record], [$name])));

        yield 'a record gets the tag';

        $this->dispatch(new UntagRecordsCommand(UntagRecordsData::new([$record], [$name])));

        yield 'a record loses the tag';

        $other = $this->tag();

        $this->dispatch(new JoinTagsCommand($other, JoinTagsData::new($tagId)));

        yield 'another tag is merged into the tag';

        $this->dispatch(new DeleteTagCommand($this->tag()));

        yield 'another tag is deleted';
    }
}
