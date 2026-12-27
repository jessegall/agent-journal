<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Commands;

use Domain\Tags\Commands\RenameTag\RenameTagCommand;
use Domain\Tags\Data\CreateTagData;
use Domain\Tags\Events\TagRenamed;
use Domain\Tags\Exceptions\TagRefused;
use Domain\Tags\Models\Tag;
use Domain\Tags\Resources\TagResource;
use Domain\Tags\Tests\Support\SeedsTags;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RenameTagCommand::class)]
final class RenameTagTest extends EngineTestCase
{
    use SeedsTags;

    public function test_a_tag_gets_another_name_or_another_spelling_and_keeps_its_records(): void
    {
        $this->actor();

        $tag = $this->tag('parcels', $this->bookmarkReference(), $this->bookmarkReference());

        $this->recordEvents();

        $this->rename($tag, 'boxes');

        $this->assertSame('Boxes', $this->rename($tag, 'Boxes')->name);
        $this->assertSame([$tag->id], Tag::query()->named('boxes')->pluck('id')->all());
        $this->assertSame(2, Tag::query()->sole()->taggedRecords()->count());

        $this->assertRaisedTimes(TagRenamed::class, 2);
    }

    public function test_the_name_of_a_tag_the_user_finds_is_refused_and_both_stay(): void
    {
        $this->actor();

        $tag = $this->tag('parcels', $this->bookmarkReference());

        $this->tag('delivery', $this->bookmarkReference());

        $this->assertThrows(fn () => $this->rename($tag, 'Delivery'), TagRefused::class);
        $this->assertDatabaseCount('tags', 2);
        $this->assertSame('parcels', Tag::query()->findOrFail($tag->id)->name);
    }

    public function test_the_name_of_a_tag_nobody_finds_is_taken_over_with_what_it_holds(): void
    {
        $this->actor();

        $hidden = $this->bookmarkReference();
        $tag = $this->tag('parcels', $this->bookmarkReference());

        $this->tag('delivery', $hidden);
        $this->hideBookmark($hidden);

        $this->rename($tag, 'delivery');

        $kept = Tag::query()->sole();

        $this->assertSame([$tag->id, 'delivery', 2], [$kept->id, $kept->name, $kept->taggedRecords()->count()]);
    }

    /**
     * Gives the tag the name.
     */
    private function rename(TagResource $tag, string $name): TagResource
    {
        return $this->dispatch(new RenameTagCommand($tag->id, CreateTagData::new($name)));
    }
}
