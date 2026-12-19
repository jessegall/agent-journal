<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberMoved;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Resources\InboxResource;

#[CommandTest(MoveInboxMemberCommand::class)]
final class MoveInboxMemberTest extends EngineTestCase
{
    public function test_the_actor_moves_a_tab_between_two_others_and_to_both_ends(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(label: 'First', members: [$actor]);

        $this->travel(1)->seconds();

        $second = $inboxes->create(label: 'Second', members: [$actor]);

        $this->travel(1)->seconds();

        $third = $inboxes->create(label: 'Third', members: [$actor]);

        $this->recordEvents();

        $this->dispatch(new MoveInboxMemberCommand($third->id, new Some($first->id), new Some($second->id)));

        $this->assertSame([$first->id, $third->id, $second->id], $this->tabOrder($actor));
        $this->assertRaised(InboxMemberMoved::class);

        $this->dispatch(new MoveInboxMemberCommand($third->id, None::create(), new Some($first->id)));

        $this->assertSame([$third->id, $first->id, $second->id], $this->tabOrder($actor));

        $this->dispatch(new MoveInboxMemberCommand($third->id, new Some($second->id)));

        $this->assertSame([$first->id, $second->id, $third->id], $this->tabOrder($actor));
    }

    public function test_a_tab_is_not_moved_beside_an_inbox_that_is_gone_or_left(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create('First', $actor);
        $deleted = $inboxes->create('Second', $actor);
        $left = $inboxes->create('Third', $this->newActor());
        $order = $this->tabOrder($actor);

        $inboxes->delete($deleted->id);

        $this->assertThrows(fn () => $inboxes->move($first->id, $deleted->id), RecordMissing::class);
        $this->assertThrows(fn () => $inboxes->move($first->id, null, $left->id), InboxRefused::class);
        $this->assertSame([$first->id], array_values(array_intersect($order, $this->tabOrder($actor))));
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $owner = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$owner]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new MoveInboxMemberCommand($inbox->id)));
    }

    /**
     * The ids of the actor's open tabs from the first to the last.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function tabOrder(Actor $actor): array
    {
        $tabs = $this->domain(InboxesApi::class)->findMany(InboxFilters::shownTo($actor)->withTabPosition($actor));

        return $tabs->sortBy(self::tabPositionOf(...))->pluck('id')->values()->all();
    }

    /**
     * Where the actor's tab of the inbox stands.
     */
    private static function tabPositionOf(InboxResource $inbox): float
    {
        return $inbox->tabPosition()->getOrElse(INF);
    }
}
