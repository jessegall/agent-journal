<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Pages;

use Domain\Core\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InboxesIndexPage::class)]
final class InboxesIndexPageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_actor_sees_the_inboxes_they_are_in(): void
    {
        $actor = $this->actor();
        $viewers = $this->openInbox('Mine', [$actor]);

        $this->travel(1)->second();
        $newest = $this->openInbox('Newest', [$actor]);
        $this->openInbox('Not mine');

        DB::enableQueryLog();
        $this->get('/inboxes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Inboxes')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.1.key', $viewers->id)
            ->where('results.items.1.href', route('inboxes.show', $viewers->id))
            ->where('selectedKey', null));
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $pages = array_values(array_filter($queries, static fn (array $entry): bool => str_contains(
            $entry['query'],
            'from "inboxes"',
        ) && str_contains($entry['query'], 'order by "created_at" desc, "id" desc limit 50')));
        $this->assertCount(1, $pages);

        DB::statement('set local enable_seqscan = off');
        DB::statement('set local enable_sort = off');
        $lookup = $pages[0];
        $plan = DB::selectOne('explain (format json) '.$lookup['query'], $lookup['bindings']);

        $this->assertStringContainsString('inboxes_created_at_id_index', $plan->{'QUERY PLAN'});
    }

    public function test_an_actor_in_no_inbox_sees_the_empty_list(): void
    {
        $this->actor();

        $this->get('/inboxes')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.isBlank', true)
            ->has('frame.empty.title'));
    }
}
