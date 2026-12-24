<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use Domain\Chat\Commands\CreateSubagentMark\CreateSubagentMarkCommand;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateSubagentMarkCommand::class)]
final class CreateSubagentMarkTest extends EngineTestCase
{
    public function test_the_mark_of_the_message_comes_into_the_chat(): void
    {
        $actor = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor])->id;

        $this->recordEvents();

        $mark = $this->dispatch(new CreateSubagentMarkCommand($chatId, 'message-1'));

        $this->assertSame(ChatMarkType::SubagentMessage, $mark->type);
        $this->assertSame([$chatId, 'message-1'], [$mark->inboxId, $mark->subagentMessageId->get()]);
        $this->assertRaised(ChatMarkCreated::class);
    }
}
