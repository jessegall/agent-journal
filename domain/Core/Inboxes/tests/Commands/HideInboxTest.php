<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberHidden;
use Domain\Core\Inboxes\Exceptions\InboxRefused;

#[CommandTest(HideInboxCommand::class)]
final class HideInboxTest extends EngineTestCase
{
    public function test_the_member_hides_the_inbox_once(): void
    {
        $actor = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);

        $this->recordEvents();

        $this->dispatch(new HideInboxCommand($inbox->id));
        $this->dispatch(new HideInboxCommand($inbox->id));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $actor->actorId(),
            'is_hidden' => true,
        ]);

        $this->assertRaised(InboxMemberHidden::class);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $owner = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$owner]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor(
            $stranger,
            fn () => $this->dispatch(
                new HideInboxCommand($inbox->id),
            ),
        );
    }
}
