<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Pages;

use Domain\Tags\Http\Pages\TagsIndexPage;
use Domain\Tags\Tests\Support\SeedsTags;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(TagsIndexPage::class)]
final class TagsIndexPageTest extends EngineTestCase
{
    use SeedsTags;

    public function test_the_most_used_tag_stands_first_with_what_it_holds_and_the_last_used_beside_the_list(): void
    {
        $this->actor();

        $task = $this->task('Compare two price lists');
        $stock = $this->tag('stock', $this->task(), $task, $this->document());
        $prices = $this->tag('prices', $task);
        $counts = [trans_choice('tasks.landing.count', 2), trans_choice('documents.landing.count', 1)];

        $this->get('/tags')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 2)
            ->where('results.items.0.key', $stock->id)
            ->where('results.items.0.count', 3)
            ->where('results.items.0.line', implode(' · ', $counts))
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

    public function test_the_tags_to_choose_from_are_read_when_the_list_opens(): void
    {
        $this->actor();

        $tag = $this->tag('stock', $this->task());

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('tagChoices')
            ->reloadOnly('tagChoices', fn (AssertableInertia $reload) => $reload
                ->where('tagChoices.0.id', $tag->id)
                ->where('tagChoices.0.count', 1)));
    }

    public function test_the_tags_one_record_has_stand_in_a_part_of_their_own_which_folds(): void
    {
        $this->actor();

        $task = $this->task();

        $this->tag('stock', $task, $this->note());
        $this->tag('stocking', $task);
        $this->tag('prices', $task);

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
