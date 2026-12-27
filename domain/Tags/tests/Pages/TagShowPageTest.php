<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Pages;

use Domain\Tags\Http\Pages\TagShowPage;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TagShowPage::class)]
final class TagShowPageTest extends EngineTestCase
{
    use SeedsTags;

    public function test_a_tag_shows_its_newest_records_and_the_way_to_all_of_them(): void
    {
        $this->actor();

        $bookmarks = array_map(fn (int $number): string => $this->bookmarkReference("Part {$number}"), range(1, 9));
        $tag = $this->tag('stock', ...$bookmarks);
        $latestId = Str::after($bookmarks[8], ':');

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', 'stock')
            ->where('reader.facts.0', trans_choice('tags.landing.records', 9))
            ->has('groups', 1)
            ->where('groups.0.section.title', 'Bookmarks')
            ->where('groups.0.section.count', 9)
            ->has('groups.0.section.lines', 8)
            ->where('groups.0.section.lines.0.href', route('bookmarks.show', $latestId))
            ->where('groups.0.all.href', route('bookmarks.index', ['tag' => $tag->id])));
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
