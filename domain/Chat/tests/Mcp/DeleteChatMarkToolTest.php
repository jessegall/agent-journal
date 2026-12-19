<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;

#[ToolTest(DeleteChatMarkTool::class)]
final class DeleteChatMarkToolTest extends EngineTestCase
{
    public function test_the_mark_goes(): void
    {
        $chat = $this->chat();

        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reading');

        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        JournalServer::tool(DeleteChatMarkTool::class, ['mark' => $mark->id])->assertHasNoErrors();

        $this->assertDatabaseCount('chat_marks', 0);
    }

    private function chat(): InboxContract
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
    }
}
