<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Pages;

use Domain\Tags\Http\Pages\TagShowPage;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\CountsQueries;
use Domain\Tags\Tests\Support\SeedsTags;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(TagShowPage::class)]
final class TagShowPageTest extends EngineTestCase
{
    use CountsQueries;
    use ReadsLiveEvents;
    use SeedsTags;

    public function test_the_show_query_count(): void
    {
        $this->actor();
        $tag = $this->tag('stock', $this->bookmarkReference());

        $count = $this->queryCountOf(fn () => $this->get("/tags/{$tag->id}")->assertOk());

        $this->assertSame(12, $count);
    }

    public function test_the_groups_reload_query_count(): void
    {
        $this->actor();
        $tag = $this->tag('stock', $this->bookmarkReference());
        $response = $this->get("/tags/{$tag->id}");

        $count = $this->queryCountOf(fn () => $response->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly('groups', fn (AssertableInertia $reload) => $reload->has('groups')),
        ));

        $this->assertSame(4, $count);
    }

    public function test_a_tag_shows_its_newest_records_and_the_way_to_all_of_them(): void
    {
        $this->actor();

        $bookmarks = array_map(fn (int $number): string => $this->bookmarkReference("Part {$number}"), range(1, 9));
        $tag = $this->tag('stock', ...$bookmarks);
        $latestId = Str::after($bookmarks[8], ':');

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('title', 'stock')
            ->where('reader.title', 'stock')
            ->where('reader.facts.0', trans_choice('tags.landing.records', 9))
            ->has('groups', 1)
            ->where('groups.0.section.title', 'Bookmarks')
            ->where('groups.0.section.count', 9)
            ->has('groups.0.section.lines', 8)
            ->where('groups.0.section.lines.0.href', route('bookmarks.show', $latestId))
            ->where('groups.0.all.href', route('bookmarks.index', ['tag' => $tag->id])));
    }

    public function test_the_records_are_read_again_for_this_tag_and_for_the_records_shown(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $this->bookmarkReference('Without the tag');
        $tag = $this->tag('stock', $bookmark);

        $events = $this->liveEventsOf("/tags/{$tag->id}", 'groups');

        $this->assertSame(["TagEvent@tag:{$tag->id}", 'BookmarkEvent'], $events);
    }

    public function test_a_tag_whose_records_are_all_gone_still_opens(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();
        $tag = $this->tag('stock', $bookmark);

        $this->deleteBookmark($bookmark);

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page->has('groups', 0));
    }

    public function test_a_tag_of_a_hidden_record_alone_is_not_found(): void
    {
        $user = $this->actor();
        $bookmark = $this->bookmarkReference();
        $tag = $this->tag('stock', $bookmark);

        $this->hideBookmark($bookmark);

        $this->withExceptionHandling()->get("/tags/{$tag->id}")->assertNotFound();

        $this->assertSame([], Tag::query()->mostUsedFirst($user)->get()->all());
    }
}
