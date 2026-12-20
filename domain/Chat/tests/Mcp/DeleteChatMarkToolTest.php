<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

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

    public function test_a_mark_of_somebody_else_stays(): void
    {
        $chat = $this->chat();
        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Reading');
        $mark = $this->dispatch(new CreateChatMarkCommand($chat->id, $data));

        $this->asActor($this->newActor(), function () use ($mark): void {
            JournalServer::tool(DeleteChatMarkTool::class, ['mark' => $mark->id])
                ->assertHasErrors([__('core.policy.unavailable')]);
        });

        $this->assertDatabaseHas('chat_marks', ['id' => $mark->id]);
    }

    private function chat(): InboxContract
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
    }
}
