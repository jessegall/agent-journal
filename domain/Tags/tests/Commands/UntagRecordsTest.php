<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Tags\Commands\UntagRecords\UntagRecordsCommand;
use Domain\Tags\Data\UntagRecordsData;
use Domain\Tags\Tests\Support\SeedsTags;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UntagRecordsCommand::class)]
final class UntagRecordsTest extends EngineTestCase
{
    use SeedsTags;

    public function test_only_the_named_record_loses_the_tag(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $this->tag('stock', $bookmark, $this->bookmarkReference(title: 'Another'), $this->bookmarkReference());

        $this->dispatch(new UntagRecordsCommand(UntagRecordsData::new([$bookmark], ['stock'])));

        $this->assertDatabaseCount('tagged_records', 2);
        $this->assertDatabaseMissing('tagged_records', ['record_id' => Str::after($bookmark, ':')]);
    }

    public function test_a_tag_nothing_has_any_more_does_not_show_and_its_name_brings_it_back(): void
    {
        $user = $this->actor();
        $bookmark = $this->bookmarkReference();
        $otherBookmark = $this->bookmarkReference();
        $tag = $this->tag('stock', $bookmark, $otherBookmark);

        $this->dispatch(new UntagRecordsCommand(UntagRecordsData::new([$bookmark], ['stock'])));

        $this->assertSame(['stock'], $this->namesFor($user));

        $this->deleteBookmark($otherBookmark);

        $this->assertSame([], $this->namesFor($user));
        $this->assertSame($tag->id, $this->tag('Stock', $bookmark)->id);
        $this->assertSame(['stock'], $this->namesFor($user));
    }
}
