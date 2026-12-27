<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Chat\Mcp\Tools\DeleteChatPinTool;
use Domain\Chat\Tests\Support\SeedsChatPins;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteChatPinTool::class)]
final class DeleteChatPinToolTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsChatPins;
    use SeedsDockItems;

    public function test_an_agent_closes_a_pin_by_what_it_opens_and_only_once(): void
    {
        $chatId = $this->workingChat();
        $destination = ['destination' => 'https://example.com/booking'];

        $this->pin($chatId, $destination['destination']);

        JournalServer::tool(DeleteChatPinTool::class, $destination)->assertHasNoErrors();

        $this->assertSame([], $this->pinnedTextsIn($chatId));

        JournalServer::tool(
            DeleteChatPinTool::class,
            $destination,
        )->assertHasErrors([__('chat.pin_refused.not_pinned')]);
    }

    public function test_a_child_closes_its_own_pin_in_the_chat_of_the_user_and_leaves_that_of_another(): void
    {
        [$chatId, $hostActorId] = $this->workAsChildInUserChat();

        $this->asActor($hostActorId, fn () => $this->pin($chatId, 'https://example.com/taken', 'Of the starter'));
        $this->pin($chatId, 'https://example.com/mine', 'Mine');

        JournalServer::tool(
            DeleteChatPinTool::class,
            ['destination' => 'https://example.com/mine'],
        )->assertHasNoErrors();
        JournalServer::tool(DeleteChatPinTool::class, ['destination' => 'https://example.com/taken'])
            ->assertHasErrors([__('chat.pin_refused.of_another')]);

        $this->assertSame(['Of the starter'], $this->pinnedTextsIn($chatId));
    }
}
