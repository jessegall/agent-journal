<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Tests(InboxFilters::class)]
final class InboxFiltersTest extends EngineTestCase
{
    public function test_inboxes_are_given_in_the_order_their_ids_are_given(): void
    {
        $first = $this->inbox('First');
        $second = $this->inbox('Second');
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertSame([$second->id, $first->id], $inboxes->findMany([$second->id, $first->id])->keys()->all());

        $actual = $inboxes->findMany($second->id, 'gone', $first->id)->keys()->all();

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

        $this->assertCount(0, $this->domain(InboxesApi::class)->findMany([]));
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_a_read_of_every_inbox_there_is_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->domain(InboxesApi::class)->findMany(InboxFilters::all());
    }

    public function test_ids_beside_filters_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->domain(InboxesApi::class)->findMany(InboxFilters::all(), 'one');
    }

    public function test_an_actor_finds_only_the_inboxes_it_is_in(): void
    {
        $other = $this->newActor();
        $foreignInbox = $this->domain(InboxesApi::class)->create(label: 'Theirs', members: [$other]);
        $actor = $this->actor();
        $actorInbox = $this->domain(InboxesApi::class)->create(label: 'Own', members: [$actor]);
        $filters = InboxFilters::forActor($actor);
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertSame([$actorInbox->id], $inboxes->findMany($filters)->keys()->all());
        $this->assertTrue($inboxes->find($actorInbox->id, $filters)->isDefined());
        $this->assertFalse($inboxes->exists($foreignInbox->id, new Some($filters)));

        $this->expectException(ModelNotFoundException::class);

        $inboxes->findOrFail($foreignInbox->id, $filters);
    }

    public function test_a_hidden_inbox_is_left_out_of_those_shown(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $hidden = $inboxes->create(label: 'Hidden', members: [$actor]);
        $open = $inboxes->create(label: 'Open', members: [$actor]);

        $inboxes->hide($hidden->id);

        $this->assertSame([$open->id], $inboxes->findMany(InboxFilters::shownTo($actor))->keys()->all());
        $this->assertCount(0, $inboxes->findMany(InboxFilters::shownTo($actor)->except($open->id)));
    }

    public function test_a_page_holds_the_inboxes_whose_label_holds_the_words_as_they_are_written(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->create(label: 'Half done', members: [$actor]);

        $found = $inboxes->create(label: '50% done', members: [$actor]);

        $page = $inboxes->paginate(5, InboxFilters::forActor($actor)->labelContains('% DONE')->withUnreadCount($actor));

        $this->assertSame([$found->id], array_column($page->items(), 'id'));
        $this->assertSame(0, $page->items()[0]->unreadCount());
    }

    public function test_the_members_are_given_only_when_they_are_selected(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor]);
        $found = $inboxes->findOrFail($inbox->id, InboxFilters::all()->withMembers());

        $this->assertSame([$actor->actorId()], $found->memberActorIds());

        $this->expectException(RelationNotSelected::class);

        $inboxes->findOrFail($inbox->id)->memberActorIds();
    }

    public function test_an_inbox_without_members_has_an_empty_list_of_them(): void
    {
        $inbox = $this->inbox('Empty');
        $found = $this->domain(InboxesApi::class)->findOrFail($inbox->id, InboxFilters::all()->withMembers());

        $this->assertSame([], $found->memberActorIds());
    }

    private function inbox(string $label): InboxContract
    {
        return $this->domain(InboxesApi::class)->create(label: $label);
    }
}
