<?php

declare(strict_types=1);

namespace Tests\Http;

use Domain\Notes\NotesDomain;
use Domain\Tags\Http\TagGroupReader;
use Domain\Tags\Tests\Support\SwitchesDomainsOff;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Tags\SeedsTagExamples;

/**
 * Proves how a tag page groups records from different domains.
 */
#[TestSubject(TagGroupReader::class)]
final class TagGroupReaderTest extends EngineTestCase
{
    use SeedsTagExamples;
    use SwitchesDomainsOff;

    public function test_a_tag_shows_the_newest_of_each_sort_and_the_way_to_all_of_them(): void
    {
        $this->actor();

        $tasks = array_map(fn (int $number): string => $this->task("Part {$number}"), range(1, 9));
        $tag = $this->tag('stock', $this->note(), $this->document(), ...$tasks);
        $latestId = Str::after($tasks[8], ':');

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', 'stock')
            ->where('reader.facts.0', trans_choice('tags.landing.records', 11))
            ->has('groups', 3)
            ->where('groups.0.section.title', 'Tasks')
            ->where('groups.0.section.count', 9)
            ->has('groups.0.section.lines', 8)
            ->where('groups.0.section.lines.0.href', route('tasks.show', $latestId))
            ->where('groups.0.all.href', route('tasks.index', ['tag' => $tag->id]))
            ->where('groups.1.section.title', 'Notes')
            ->where('groups.1.all', null)
            ->where('groups.2.section.title', 'Documents'));
    }

    public function test_the_records_of_a_domain_that_is_off_leave_the_page_and_its_count(): void
    {
        $this->actor();

        $tag = $this->tag('stock', $this->note(), $this->task());

        $this->switchOff(NotesDomain::class);

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('groups', 1)
            ->where('reader.facts.0', trans_choice('tags.landing.records', 1)));
    }
}
