<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\DeleteChatPinTool;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteChatPinTool::class)]
final class DeleteChatPinToolTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_an_agent_closes_a_pin_by_what_it_opens_and_only_once(): void
    {
        $chatId = $this->workingChat();
        $destination = ['destination' => 'https://example.com/booking'];

        $this->pin($chatId, $destination['destination']);

        JournalServer::tool(DeleteChatPinTool::class, $destination)->assertHasNoErrors();

        $this->assertSame([], $this->pinnedTextsIn($chatId));

        JournalServer::tool(DeleteChatPinTool::class, $destination)->assertHasErrors([__('chat.pin_refused.not_pinned')]);
    }
}
