<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Domains\Paginated;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(InboxFilters::class)]
final class InboxFiltersTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    public function test_inboxes_are_given_in_the_order_their_ids_are_given(): void
    {
        $first = $this->inbox('First');
        $second = $this->inbox('Second');
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertSame([$second->id, $first->id], $inboxes->findManyById([$second->id, $first->id])->keys()->all());

        $actual = $inboxes->findManyById([$second->id, 'gone', $first->id])->keys()->all();

        $this->assertSame(
            [$second->id, $first->id],
            $actual,
        );

        $this->assertSame(
            [$first->id],
            $inboxes->findMany(InboxFilters::all()->only($first->id, $second->id)->only($first->id))->keys()->all(),
        );
    }

    public function test_no_ids_give_no_inboxes_without_a_query(): void
    {
        $this->inbox('First');

        DB::enableQueryLog();

        $this->assertCount(0, $this->domain(InboxesApi::class)->findManyById([]));
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_a_read_of_every_inbox_there_is_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->domain(InboxesApi::class)->findMany(InboxFilters::all());
    }

    public function test_an_actor_finds_only_the_inboxes_it_is_in(): void
    {
        $other = $this->newActor();
        $foreignInbox = $this->openInbox('Theirs', [$other]);
        $actor = $this->actor();
        $actorInbox = $this->openInbox('Own', [$actor]);
        $filters = InboxFilters::forActor($actor);
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertSame([$actorInbox->id], $inboxes->findMany($filters)->keys()->all());
        $this->assertTrue(Option::fromValue($inboxes->findMany($filters->only($actorInbox->id))->first())->isDefined());
        $this->assertFalse($inboxes->findMany($filters->only($foreignInbox->id))->isNotEmpty());
    }

    public function test_an_inbox_the_actor_is_not_in_counts_nothing_unread_and_reads_none_of_its_messages(): void
    {
        $member = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $foreign = $this->openInbox('Theirs', [$member]);
        $viewer = $this->actor();

        $this->asActor($member, static fn () => $inboxes->send($foreign->id, 'Hello'));

        $filters = InboxFilters::all()->only($foreign->id)->withUnreadCount($viewer);
        $unreadCount = null;

        $read = $this->recordsReadFrom('messages', static function () use ($inboxes, $filters, &$unreadCount): void {
            $unreadCount = $inboxes->findMany($filters)->sole()->unreadCount();
        });

        $this->assertSame(0, $unreadCount);
        $this->assertSame(0, $read);
    }

    public function test_the_unread_count_of_a_chat_of_many_messages_reads_no_message_of_it(): void
    {
        $writer = $this->newActor();
        $reader = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->inboxWith($writer, $reader);
        $this->fillInboxReadBy($inbox->id, $writer, $reader, 2000, 2);
        $filters = InboxFilters::all()->only($inbox->id)->withUnreadCount($reader);
        $unreadCount = null;

        $read = $this->recordsReadFrom('messages', static function () use ($inboxes, $filters, &$unreadCount): void {
            $unreadCount = $inboxes->findMany($filters)->sole()->unreadCount();
        });

        $this->assertSame(2, $unreadCount);
        $this->assertSame(0, $read);
    }

    public function test_a_hidden_inbox_is_left_out_of_those_shown(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $hidden = $this->openInbox('Hidden', [$actor]);
        $open = $this->openInbox('Open', [$actor]);

        $inboxes->hide($hidden->id);

        $this->assertSame([$open->id], $inboxes->findMany(InboxFilters::shownTo($actor))->keys()->all());
        $this->assertCount(0, $inboxes->findMany(InboxFilters::shownTo($actor)->except($open->id)));
    }

    public function test_the_time_a_member_joins_keeps_its_fraction_of_a_second(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $joinedAt = now()->startOfSecond()->addMilliseconds(250);

        $this->travelTo($joinedAt);

        $inbox = $this->openInbox('Talk', $actor);
        $filters = InboxFilters::all()->withMembers()->only($inbox->id);
        $memberInbox = $inboxes->findMany($filters)->sole();

        $this->assertEquals($joinedAt, $memberInbox->joinedAtOf($actor->actorId())->get());
    }

    public function test_a_page_holds_the_inboxes_whose_label_holds_the_words_as_they_are_written(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);

        $this->openInbox('Half done', [$actor]);

        $found = $this->openInbox('50% done', [$actor]);
        $withUnreadCount = InboxFilters::forActor($actor)->labelContains('% DONE')->withUnreadCount($actor);

        $page = $inboxes->findMany(
            $withUnreadCount,
            new Paginated(5),
        );

        $this->assertSame([$found->id], array_column($page->items(), 'id'));
        $this->assertSame(0, $page->items()[0]->unreadCount());
    }

    public function test_the_words_find_an_inbox_by_its_label_and_by_the_name_of_another_member(): void
    {
        $viewer = $this->actor();
        $agent = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $named = $this->openInbox('Garden notes', [$viewer]);
        $joined = $this->openInbox('Webshop', [$viewer, $agent]);

        $this->openInbox('Mail four', [$viewer]);
        $this->openInbox('Garden of others', [$agent]);

        $ownInboxes = InboxFilters::forActor($viewer);
        $foundByLabel = $inboxes->findMany($ownInboxes->labelOrMemberContains('garden', $viewer));
        $foundByMember = $inboxes->findMany($ownInboxes->labelOrMemberContains($agent->name(), $viewer));

        $this->assertSame([$named->id], $foundByLabel->keys()->all());
        // The viewer has the same name, and its other inboxes are not found by it.
        $this->assertSame([$joined->id], $foundByMember->keys()->all());
    }

    public function test_an_inbox_was_last_written_at_its_newest_message_or_else_when_it_was_created(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $createdAt = now()->startOfSecond();

        $this->travelTo($createdAt);

        $silent = $this->openInbox('Silent', [$viewer]);
        $written = $this->openInbox('Written', [$viewer]);
        $writtenAt = $createdAt->copy()->addHour();

        $this->travelTo($writtenAt);

        $inboxes->send($written->id, 'Hello');

        $found = $inboxes->findMany(InboxFilters::forActor($viewer)->withLastWrittenAt());

        $this->assertEquals($createdAt, $found[$silent->id]->lastWrittenAt());
        $this->assertEquals($writtenAt, $found[$written->id]->lastWrittenAt());

        $this->expectException(RelationNotSelected::class);

        $inboxes->findOrFailById($silent->id)->lastWrittenAt();
    }

    public function test_the_members_are_given_only_when_they_are_selected(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$actor]);
        $found = $inboxes->findMany(InboxFilters::all()->withMembers()->only($inbox->id))->sole();

        $this->assertSame([$actor->actorId()], $found->memberActorIds());

        $this->expectException(RelationNotSelected::class);

        $inboxes->findOrFailById($inbox->id)->memberActorIds();
    }

    public function test_an_inbox_without_members_has_an_empty_list_of_them(): void
    {
        $inbox = $this->inbox('Empty');

        $found = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($inbox->id))
            ->sole();

        $this->assertSame([], $found->memberActorIds());
    }

    public function test_an_inbox_batch_with_members_uses_one_query(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $talk = $this->openInbox('Talk', [$actor]);
        $empty = $this->inbox('Empty');
        $filters = InboxFilters::all()->withMembers()->only($talk->id, $empty->id, 'gone');

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $found = $inboxes->findMany($filters);

            $this->assertSame([$talk->id, $empty->id], $found->keys()->all());
            $this->assertSame([$actor->actorId()], $found[$talk->id]->memberActorIds());
            $this->assertSame([], $found[$empty->id]->memberActorIds());
            $this->assertCount(1, DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }

    private function inbox(string $label): InboxContract
    {
        return $this->openInbox($label);
    }
}
