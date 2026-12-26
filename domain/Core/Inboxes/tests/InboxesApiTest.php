<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\InboxMemberContract;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(InboxesApi::class)]
final class InboxesApiTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The queries of one message in a chat of a user alone, with everything that listens to it.
     */
    private const int QUERIES_ALONE = 13;

    /**
     * The queries of one message to an agent, with the card for its next tool, and without the
     * reply and the links the workers make afterwards.
     */
    private const int QUERIES_WITH_AGENT = 36;

    /**
     * The queries of the search for the records one message names, which a worker makes.
     */
    private const int QUERIES_OF_MENTIONS = 2;

    public function test_the_members_of_an_inbox_are_found_and_one_that_is_gone_has_none(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $members = [$this->actor(), $this->agentActor()];
        $inboxId = $this->openInbox('Talk', $members)->id;

        $this->assertEqualsCanonicalizing(
            array_map(static fn (Actor $member): string => $member->actorId(), $members),
            $inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds()),
        );

        $this->assertSame(
            [InboxAccess::Full, InboxAccess::Full],
            $inboxes->findMembers(InboxMemberFilters::inInbox($inboxId))->map(
                static fn (InboxMemberContract $member): InboxAccess => $member->access,
            )->values()->all(),
        );

        $gone = InboxMemberFilters::inInbox('01jgone0000000000000000000');

        $this->assertSame([], $inboxes->findMembers($gone, new ActorIds()));
    }

    public function test_sending_a_message_takes_no_more_queries_than_it_needs(): void
    {
        Queue::fake();

        $this->assertQueriesOfSend(self::QUERIES_ALONE, $this->actor());
    }

    public function test_sending_a_message_to_an_agent_takes_no_more_queries_than_it_needs(): void
    {
        Queue::fake();

        $this->assertQueriesOfSend(self::QUERIES_WITH_AGENT, $this->actor(), $this->agentActor());
    }

    public function test_the_search_for_the_records_a_message_names_takes_two_queries(): void
    {
        Queue::fake();

        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Talk', [$this->actor()])->id;
        $message = $inboxes->send($inboxId, 'Good morning to you');

        $queries = $this->queriesOf(fn () => $this->app->call([new MentionLinker($inboxId, $message->id), 'handle']));

        $this->assertCount(self::QUERIES_OF_MENTIONS, $queries, implode("\n", $queries));
    }

    /**
     * Checks how many queries a second message takes in a chat of the actors.
     */
    private function assertQueriesOfSend(int $expected, Actor ...$members): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Talk', array_values($members))->id;

        $inboxes->send($inboxId, 'Good morning');

        $queries = $this->queriesOf(static fn () => $inboxes->send($inboxId, 'How are you today?'));

        $this->assertCount($expected, $queries, implode("\n", $queries));
    }

    /**
     * The queries the work runs.
     *
     * @param  callable(): mixed  $work
     * @return list<string>
     */
    private function queriesOf(callable $work): array
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $work();

        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }
}
