<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\RefuseChatMark\RefuseChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\RefuseChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;

#[CommandTest(RefuseChatMarkCommand::class)]
final class RefuseChatMarkTest extends EngineTestCase
{
    private const string REASON = 'Your profile does not allow the shell.';

    public function test_a_refused_call_becomes_a_refusal_with_its_reason_and_shows_no_tool_in_use(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $data = CreateChatMarkData::from(['type' => ChatMarkType::Using, 'subject' => 'Bash']);
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data, None::create()));

        $this->recordEvents();

        $this->dispatch(new RefuseChatMarkCommand($mark->id, RefuseChatMarkData::from(['reason' => self::REASON])));

        $refused = ChatMark::query()->findOrFail($mark->id);

        $this->assertTrue($refused->isRefused());
        $this->assertTrue($refused->usedTool()->isEmpty());
        $this->assertSame([self::REASON], array_column($refused->details->toArray(), 'value'));
        $this->assertRaised(ChatMarkUpdated::class);
    }
}
