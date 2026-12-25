<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\MarkSubagentMessage\MarkSubagentMessageCommand;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MarkSubagentMessageCommand::class)]
final class MarkSubagentMessageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_mark_of_the_message_comes_into_the_chat(): void
    {
        $actor = $this->actor();
        $chatId = $this->openInbox('Talk', [$actor])->id;

        $this->recordEvents();

        $mark = $this->dispatch(new MarkSubagentMessageCommand($chatId, 'message-1'));

        $this->assertSame(ChatMarkType::SubagentMessage, $mark->type);
        $this->assertSame([$chatId, 'message-1'], [$mark->inboxId, $mark->subagentMessageId->get()]);
        $this->assertRaised(ChatMarkCreated::class);
    }
}
