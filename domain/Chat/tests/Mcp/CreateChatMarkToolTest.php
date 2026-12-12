<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(CreateChatMarkTool::class)]
final class CreateChatMarkToolTest extends EngineTestCase
{
    public function test_a_mark_is_drawn(): void
    {
        $chat = $this->chat();

        JournalServer::tool(CreateChatMarkTool::class, [
            'inbox' => $chat->id,
            'type' => 'using',
            'subject' => 'Bash',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('chat_marks', ['inbox_id' => $chat->id, 'type' => 'using', 'subject' => 'Bash']);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}
