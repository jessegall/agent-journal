<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\MoveInboxMember\MoveInboxMemberCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Events\InboxMemberUpdated;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(MoveInboxMemberCommand::class)]
final class MoveInboxMemberTest extends EngineTestCase
{
    public function test_the_actor_moves_a_tab_between_two_others_and_to_both_ends(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(CreateInboxData::from(['label' => 'First']), [$actor]);

        $this->travel(1)->seconds();

        $second = $inboxes->create(CreateInboxData::from(['label' => 'Second']), [$actor]);

        $this->travel(1)->seconds();

        $third = $inboxes->create(CreateInboxData::from(['label' => 'Third']), [$actor]);

        $this->recordEvents();

        $this->dispatch(new MoveInboxMemberCommand($third->id, new Some($first->id), new Some($second->id)));

        $this->assertSame([$first->id, $third->id, $second->id], $this->tabOrder($actor, $third->id));
        $this->assertRaised(InboxMemberUpdated::class);

        $this->dispatch(new MoveInboxMemberCommand($third->id, None::create(), new Some($first->id)));

        $this->assertSame([$third->id, $first->id, $second->id], $this->tabOrder($actor, $third->id));

        $this->dispatch(new MoveInboxMemberCommand($third->id, new Some($second->id), None::create()));

        $this->assertSame([$first->id, $second->id, $third->id], $this->tabOrder($actor, $third->id));
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $owner = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$owner]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new MoveInboxMemberCommand($inbox->id, None::create(), None::create())));
    }

    /**
     * The ids of the actor's open tabs from the first to the last.
     *
     * @param  Actor  $actor
     * @param  string  $openInboxId
     * @return list<string>
     */
    private function tabOrder(Actor $actor, string $openInboxId): array
    {
        $tabs = $this->domain(InboxesApi::class)->lastOpenedWithUnreadCounts($actor, $openInboxId, 12);

        return array_values($tabs->sortBy('tab_position')->modelKeys());
    }
}
