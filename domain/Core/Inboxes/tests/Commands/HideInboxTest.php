<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Events\InboxMemberHidden;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HideInboxCommand::class)]
final class HideInboxTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_member_hides_the_inbox_once(): void
    {
        $actor = $this->actor();
        $inbox = $this->openInbox('Talk', [$actor]);

        $this->recordEvents();

        $this->dispatch(new HideInboxCommand([$inbox->id]));
        $this->dispatch(new HideInboxCommand([$inbox->id]));

        $this->assertDatabaseHas('inbox_members', [
            'actor_id' => $actor->actorId(),
            'is_hidden' => true,
        ]);

        $this->assertRaised(InboxMemberHidden::class);
    }

    public function test_several_inboxes_are_hidden_together_and_none_when_the_actor_is_no_member_of_one(): void
    {
        $actor = $this->actor();
        $first = $this->openInbox('Talk', [$actor]);
        $second = $this->openInbox('Plans', [$actor]);
        $foreign = $this->openInbox('Not mine', [$this->newActor()]);

        $this->assertThrows(
            fn () => $this->dispatch(new HideInboxCommand([$first->id, $foreign->id])),
            InboxRefused::class,
        );

        $this->assertDatabaseMissing('inbox_members', ['is_hidden' => true]);

        $this->recordEvents();

        $this->dispatch(new HideInboxCommand([$first->id, $second->id]));

        $this->assertDatabaseCount('inbox_members', 3);
        $this->assertDatabaseHas('inbox_members', ['inbox_id' => $first->id, 'is_hidden' => true]);
        $this->assertDatabaseHas('inbox_members', ['inbox_id' => $second->id, 'is_hidden' => true]);
        $this->assertRaisedTimes(InboxMemberHidden::class, 2);
    }

    public function test_an_actor_outside_the_inbox_is_refused(): void
    {
        $owner = $this->actor();
        $inbox = $this->openInbox('Talk', [$owner]);
        $stranger = $this->newActor();

        $this->expectException(InboxRefused::class);

        $this->asActor(
            $stranger,
            fn () => $this->dispatch(
                new HideInboxCommand([$inbox->id]),
            ),
        );
    }
}
