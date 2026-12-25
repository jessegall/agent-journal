<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Pages;

use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Notes\NotesDomain;
use Domain\Tags\Http\Pages\TagShowPage;
use Domain\Tags\Models\Tag;
use Domain\Tags\Tests\Support\SeedsTags;
use Domain\Tags\Tests\Support\SwitchesDomainsOff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[PageTest(TagShowPage::class)]
final class TagShowPageTest extends EngineTestCase
{
    use SeedsTags;
    use SwitchesDomainsOff;

    public function test_a_tag_shows_the_newest_of_each_sort_and_the_way_to_all_of_them(): void
    {
        $this->actor();

        $tasks = array_map(fn (int $number): string => $this->task("Part {$number}"), range(1, 9));
        $tag = $this->tag('stock', $this->note(), $this->document(), ...$tasks);

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', 'stock')
            ->where('reader.facts.0', trans_choice('tags.landing.records', 11))
            ->has('groups', 3)
            ->where('groups.0.section.title', 'Tasks')
            ->where('groups.0.section.count', 9)
            ->has('groups.0.section.lines', 8)
            ->where('groups.0.section.lines.0.href', route('tasks.show', Str::after($tasks[8], ':')))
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

    public function test_a_tag_whose_records_are_all_gone_still_opens(): void
    {
        $this->actor();

        $document = $this->document();
        $tag = $this->tag('stock', $document);

        $this->dispatch(new DeleteDocumentCommand(Str::after($document, ':')));

        $this->get("/tags/{$tag->id}")->assertInertia(fn (AssertableInertia $page) => $page->has('groups', 0));
    }

    #[WritesRecords('A document that is a draft again, which no command makes of a published one.')]
    public function test_a_tag_of_a_hidden_record_alone_is_not_found(): void
    {
        $user = $this->actor();
        $document = $this->document();
        $tag = $this->tag('stock', $document);

        DB::table('documents')
            ->where('id', Str::after($document, ':'))
            ->update(['drafter_id' => $user->actorId()]);

        $this->withExceptionHandling()->get("/tags/{$tag->id}")->assertNotFound();

        $this->assertSame([], Tag::query()->mostUsedFirst($user)->get()->all());
    }
}
