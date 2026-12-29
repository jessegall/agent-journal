<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Pages;

use Domain\Tags\Http\Pages\TagsIndexPage;
use Domain\Tags\Tests\Support\CountsQueries;
use Domain\Tags\Tests\Support\SeedsTags;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TagsIndexPage::class)]
final class TagsIndexPageTest extends EngineTestCase
{
    use CountsQueries;
    use SeedsTags;

    public function test_the_index_query_count(): void
    {
        $this->actor();
        $this->tag('stock', $this->bookmarkReference());

        $count = $this->queryCountOf(fn () => $this->get('/tags')->assertOk());

        $this->assertSame(15, $count);
    }

    public function test_the_most_used_tag_stands_first_with_what_it_holds_and_the_last_used_beside_the_list(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference(title: 'Compare two price lists');
        $stock = $this->tag('stock', $this->bookmarkReference(), $bookmark, $this->bookmarkReference());
        $prices = $this->tag('prices', $bookmark);

        $this->get('/tags')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 2)
            ->where('results.items.0.key', $stock->id)
            ->where('results.items.0.count', 3)
            ->where('results.items.0.line', '3 bookmarks')
            ->where('landing.line', implode(' · ', [
                trans_choice('tags.landing.tags', 2),
                trans_choice('tags.landing.records', 3),
            ]))
            ->where('landing.sections.0.lines.0.href', route('tags.show', $prices->id))
            ->where('landing.sections.0.lines.0.line', fn (string $line): bool => str_contains($line, 'Compare two')));
    }

    public function test_without_a_tag_the_page_says_how_one_is_made(): void
    {
        $this->actor();

        $this->get('/tags')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->where('frame.empty.title', __('tags.empty_notice.title')));
    }

    public function test_the_tags_one_record_has_stand_in_a_part_of_their_own_which_folds(): void
    {
        $this->actor();

        $bookmark = $this->bookmarkReference();

        $this->tag('stock', $bookmark, $this->bookmarkReference());
        $this->tag('stocking', $bookmark);
        $this->tag('prices', $bookmark);

        $this->get('/tags')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.sections.0.isRest', true)
            ->where('results.sections.1.label', __('tags.filter.once'))
            ->where('results.sections.1.total', 2)
            ->where('results.sections.1.isFolding', true)
            ->where('results.items.0.section', 'used')
            ->where('results.items.2.section', 'once'));

        $this->get('/tags?search=stock')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.sections.1.total', 1));
    }
}
