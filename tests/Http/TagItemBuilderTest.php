<?php

declare(strict_types=1);

namespace Tests\Http;

use Domain\Tags\Support\TagItemBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Tags\SeedsTagExamples;

/**
 * Proves which record types a tag list names.
 */
#[TestSubject(TagItemBuilder::class)]
final class TagItemBuilderTest extends EngineTestCase
{
    use SeedsTagExamples;

    public function test_the_most_used_tag_names_the_count_of_each_kind_beside_the_list(): void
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
}
