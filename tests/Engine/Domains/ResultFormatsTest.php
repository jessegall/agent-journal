<?php

declare(strict_types=1);

namespace Tests\Engine\Domains;

use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Counted;
use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Domains\Ids;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Ids::class)]
final class ResultFormatsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_ids_read_one_column_in_the_order_asked_and_build_no_record(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $first = $this->openInbox('First', $this->actor())->id;
        $second = $this->openInbox('Second', $this->actor())->id;

        Inbox::retrieved(fn () => $this->fail('A record was built.'));
        DB::enableQueryLog();

        $ids = $inboxes->findMany(InboxFilters::all()->only($second, $first), new Ids());
        $queries = array_column(DB::getQueryLog(), 'query');

        $this->assertSame([$second, $first], $ids);
        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('select "id" from "inboxes"', $queries[0]);
    }

    public function test_an_empty_list_asks_the_database_nothing(): void
    {
        DB::enableQueryLog();

        $inboxes = $this->domain(InboxesApi::class);

        $this->assertSame([], $inboxes->findMany(InboxFilters::all()->only([]), new Ids()));
        $this->assertFalse($inboxes->exists(InboxFilters::all()->only([])));
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_filters_that_could_read_everything_or_load_more_are_refused(): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertThrows(
            static fn () => $inboxes->findMany(InboxFilters::all(), new Ids()),
            InvalidSelection::class,
        );

        $this->assertThrows(
            static fn () => $inboxes->findMany(InboxFilters::all()->withMembers()->limit(1), new Ids()),
            InvalidSelection::class,
        );
    }

    public function test_actor_ids_are_the_actors_the_records_belong_to(): void
    {
        $agent = $this->agentActor();

        Agent::retrieved(fn () => $this->fail('A record was built.'));

        $found = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()), new ActorIds());

        $this->assertSame([$agent->actorId()], $found);
    }

    public function test_a_count_is_one_query_that_reads_no_record_and_no_member(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $actor = $this->actor();
        $filters = InboxFilters::forActor($actor)->withMembers();

        $this->assertSame(0, $inboxes->findMany($filters, new Counted())->sum());

        $this->openInbox('First', $actor);
        $this->openInbox('Second', $actor);

        Inbox::retrieved(fn () => $this->fail('A record was built.'));
        DB::flushQueryLog();
        DB::enableQueryLog();

        $total = $inboxes->findMany($filters, new Counted())->sum();
        $queries = array_column(DB::getQueryLog(), 'query');

        $this->assertSame(2, $total);
        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('select count(*) as "aggregate" from "inboxes"', $queries[0]);
    }

    public function test_exists_says_whether_one_record_fits_without_a_bound(): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertFalse($inboxes->exists(InboxFilters::all()));

        $id = $this->openInbox('Talk', $this->actor())->id;

        $this->assertTrue($inboxes->exists(InboxFilters::all()));
        $this->assertTrue($inboxes->exists(InboxFilters::all()->only($id)));
        $this->assertFalse($inboxes->exists(InboxFilters::all()->only($this->newActor()->actorId())));
    }
}
