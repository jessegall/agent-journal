<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;

#[ToolTest(CreateChatMarkTool::class)]
final class CreateChatMarkToolTest extends EngineTestCase
{
    public function test_a_working_mark_is_drawn(): void
    {
        $chat = $this->chat();

        JournalServer::tool(CreateChatMarkTool::class, [
            'inbox' => $chat->id,
            'type' => 'working',
            'subject' => 'Reading the tests',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chat->id,
            'type' => 'working',
            'subject' => 'Reading the tests',
        ]);
    }

    public function test_a_mark_only_the_journal_writes_is_refused(): void
    {
        $chat = $this->chat();

        foreach ([
            'record',
            'stopped',
            'using',
        ] as $type) {
            JournalServer::tool(CreateChatMarkTool::class, ['inbox' => $chat->id, 'type' => $type, 'subject' => 'Bash'])
                ->assertHasErrors();
        }

        $this->assertDatabaseCount('chat_marks', 0);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}
