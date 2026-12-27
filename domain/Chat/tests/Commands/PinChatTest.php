<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Events\ChatPinned;
use Domain\Chat\Exceptions\ChatPreferenceRefused;
use Domain\Chat\Models\ChatPreference;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PinChatCommand::class)]
final class PinChatTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_member_pins_its_tab_once_and_only_its_own(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor, $this->newActor()]);

        $this->recordEvents();

        $this->dispatch(new PinChatCommand($chat->id));
        $this->dispatch(new PinChatCommand($chat->id));

        $preferences = ChatPreference::query()->forActor($actor)->inChat($chat->id)->sole();

        $this->assertTrue($preferences->isPinned());
        $this->assertDatabaseCount('chat_preferences', 1);
        $this->assertRaisedTimes(ChatPinned::class, 1);
    }

    public function test_an_actor_outside_the_chat_is_refused(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $stranger = $this->newActor();

        $this->expectException(ChatPreferenceRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new PinChatCommand($chat->id)));
    }

    /**
     * How many members hold a pinned tab.
     */
    private function pinnedMemberCount(): int
    {
        return DB::table('inbox_members')->where('is_pinned', true)->count();
    }
}
