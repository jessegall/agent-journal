<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\CreateChatPinTool;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateChatPinTool::class)]
final class CreateChatPinToolTest extends EngineTestCase
{
    use RecordsNativeChildren;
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

        JournalServer::tool(
            CreateChatPinTool::class,
            ['text' => 'Try it', 'destination' => 'task:12'],
        )->assertHasErrors();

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

    public function test_a_subagent_pins_in_the_chat_of_the_user_and_changes_no_pin_of_its_starter(): void
    {
        [$chatId, $hostActorId] = $this->workAsChildInUserChat();

        $taken = 'https://example.com/taken';

        $this->asActor($hostActorId, fn () => $this->pin($chatId, $taken, 'Of the starter'));
        $this->travel(1)->seconds();

        JournalServer::tool(CreateChatPinTool::class, [
            'text' => 'The new page is ready',
            'destination' => 'https://example.com/booking',
        ])->assertHasNoErrors();

        JournalServer::tool(CreateChatPinTool::class, ['text' => 'Mine', 'destination' => $taken])
            ->assertHasErrors([__('chat.pin_refused.of_another')]);

        $this->assertSame(['The new page is ready', 'Of the starter'], $this->pinnedTextsIn($chatId));
        $this->assertDatabaseCount('chat_pins', 2);
    }
}
