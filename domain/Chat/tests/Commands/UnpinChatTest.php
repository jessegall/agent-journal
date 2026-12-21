<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Events\ChatUnpinned;
use Domain\Chat\Exceptions\ChatPreferenceRefused;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UnpinChatCommand::class)]
final class UnpinChatTest extends EngineTestCase
{
    public function test_the_member_takes_its_tab_off_its_pinned_tabs_once(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$actor]);

        $this->dispatch(new PinChatCommand($chat->id));

        $this->recordEvents();

        $this->dispatch(new UnpinChatCommand($chat->id));
        $this->dispatch(new UnpinChatCommand($chat->id));

        $this->assertDatabaseCount('chat_preferences', 0);
        $this->assertRaisedTimes(ChatUnpinned::class, 1);
    }

    public function test_an_actor_outside_the_chat_is_refused(): void
    {
        $chat = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(ChatPreferenceRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new UnpinChatCommand($chat->id)));
    }
}
