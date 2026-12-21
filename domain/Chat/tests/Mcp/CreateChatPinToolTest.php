<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\CreateChatPinTool;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateChatPinTool::class)]
final class CreateChatPinToolTest extends EngineTestCase
{
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_an_agent_pins_a_page_and_a_record_in_the_chat_it_works_in(): void
    {
        $chatId = $this->workingChat();

        JournalServer::tool(CreateChatPinTool::class, [
            'text' => 'The new page is ready',
            'destination' => 'https://example.com/booking',
        ])->assertHasNoErrors();

        $this->travel(1)->seconds();

        JournalServer::tool(CreateChatPinTool::class, [
            'text' => 'Try the reminder',
            'destination' => $this->taskRecord(),
        ])->assertHasNoErrors();

        $this->assertSame(['Try the reminder', 'The new page is ready'], $this->pinnedTextsIn($chatId));
    }

    public function test_a_record_named_by_its_number_is_refused(): void
    {
        $this->workingChat();

        JournalServer::tool(CreateChatPinTool::class, ['text' => 'Try it', 'destination' => 'task:12'])->assertHasErrors();

        $this->assertDatabaseCount('chat_pins', 0);
    }

    public function test_an_agent_in_no_chat_is_refused_with_nowhere_to_pin(): void
    {
        $this->actor();

        JournalServer::tool(CreateChatPinTool::class, [
            'text' => 'The new page is ready',
            'destination' => 'https://example.com/booking',
        ])->assertHasErrors([__('chat.pin_refused.no_chat')]);
    }
}
