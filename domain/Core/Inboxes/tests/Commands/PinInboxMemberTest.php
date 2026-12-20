<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\PinInboxMember\PinInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberPinned;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PinInboxMemberCommand::class)]
final class PinInboxMemberTest extends EngineTestCase
{
    public function test_the_member_pins_its_tab_once_and_only_its_own(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$actor, $this->newActor()]);

        $this->recordEvents();

        $this->dispatch(new PinInboxMemberCommand($inbox->id));
        $this->dispatch(new PinInboxMemberCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $actor->actorId(),
            'is_pinned' => true,
        ]);

        $this->assertDatabaseCount('inbox_members', 2);
        $this->assertSame(1, $this->pinnedMemberCount());
        $this->assertRaised(InboxMemberPinned::class);

        $this->assertTrue(
            $inboxes->findMany(InboxFilters::all()->withPinned($actor)->only($inbox->id))->sole()->isPinned(),
        );
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new PinInboxMemberCommand($inbox->id)));
    }

    /**
     * How many members hold a pinned tab.
     */
    private function pinnedMemberCount(): int
    {
        return DB::table('inbox_members')->where('is_pinned', true)->count();
    }
}
