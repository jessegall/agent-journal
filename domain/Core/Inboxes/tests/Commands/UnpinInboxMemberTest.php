<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\UnpinInboxMember\UnpinInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberUnpinned;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxFilters;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UnpinInboxMemberCommand::class)]
final class UnpinInboxMemberTest extends EngineTestCase
{
    public function test_the_member_takes_its_tab_off_its_pinned_tabs_once(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor]);

        $inboxes->pin($inbox->id);

        $this->recordEvents();

        $this->dispatch(new UnpinInboxMemberCommand($inbox->id));
        $this->dispatch(new UnpinInboxMemberCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $actor->actorId(),
            'is_pinned' => false,
        ]);

        $this->assertRaised(InboxMemberUnpinned::class);

        $this->assertFalse(
            $inboxes->findMany(InboxFilters::all()->withPinned($actor)->only($inbox->id))->sole()->isPinned(),
        );
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new UnpinInboxMemberCommand($inbox->id)));
    }
}
