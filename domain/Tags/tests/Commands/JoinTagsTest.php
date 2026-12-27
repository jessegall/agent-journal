<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Tags\Commands\JoinTags\JoinTagsCommand;
use Domain\Tags\Data\JoinTagsData;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinTagsCommand::class)]
final class JoinTagsTest extends EngineTestCase
{
    use SeedsTags;

    public function test_every_record_moves_once_and_a_tag_of_other_records_is_left_alone(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $secondBookmark = $this->bookmarkReference();
        $otherBookmark = $this->bookmarkReference();

        $gone = $this->tag('docs', $bookmark, $secondBookmark);
        $kept = $this->tag('documents', $bookmark, $otherBookmark);
        $prices = $this->tag('prices', $bookmark);

        $this->dispatch(new JoinTagsCommand($gone->id, JoinTagsData::new($kept->id)));

        $held = Tag::query()->findOrFail($kept->id)->taggedRecords()->get()
            ->map(static fn ($tagged): string => $tagged->record()->toText())
            ->all();

        $this->assertEqualsCanonicalizing([$otherBookmark, $secondBookmark, $bookmark], $held);
        $this->assertNull(Tag::query()->find($gone->id));
        $this->assertSame(1, Tag::query()->findOrFail($prices->id)->taggedRecords()->count());
    }

    public function test_a_tag_joins_no_tag_that_is_gone_or_itself(): void
    {
        $this->actor();

        $tag = $this->tag('docs', $this->bookmarkReference());

        $this->assertThrows(
            fn () => $this->dispatch(new JoinTagsCommand($tag->id, JoinTagsData::new($tag->id))),
            TagRefused::class,
        );

        $this->assertDatabaseCount('tagged_records', 1);
    }
}
