<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\LetAgentsReadOutside\LetAgentsReadOutsideCommand;
use Domain\Chat\Events\ChatSettingsUpdated;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LetAgentsReadOutsideCommand::class)]
final class LetAgentsReadOutsideTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_chat_allows_it_from_the_start_and_takes_it_back(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->assertTrue(ChatSettings::ofChat($chatId)->lets_read_outside);

        foreach ([false, true] as $isAllowed) {
            $this->recordEvents();

            $this->dispatch(new LetAgentsReadOutsideCommand($chatId, $isAllowed));

            $this->assertSame($isAllowed, ChatSettings::ofChat($chatId)->lets_read_outside);
            $this->assertRaised(ChatSettingsUpdated::class);
        }
    }
}
