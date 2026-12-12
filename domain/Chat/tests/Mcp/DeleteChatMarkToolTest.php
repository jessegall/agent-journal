<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Resources\InboxResource;
use PhpOption\None;

#[Tests(DeleteChatMarkTool::class)]
final class DeleteChatMarkToolTest extends EngineTestCase
{
    public function test_the_mark_goes(): void
    {
        $chat = $this->chat();
        $mark = $this->dispatch(new CreateChatMarkCommand($this->actor()->getKey(), $chat->id, CreateChatMarkData::from(['type' => ChatMarkType::Done]), None::create()));

        JournalServer::tool(DeleteChatMarkTool::class, ['mark' => $mark->id])->assertHasNoErrors();

        $this->assertDatabaseCount('chat_marks', 0);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
    }
}
