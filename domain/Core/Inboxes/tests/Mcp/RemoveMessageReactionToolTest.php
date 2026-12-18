<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;

#[ToolTest(RemoveMessageReactionTool::class)]
final class RemoveMessageReactionToolTest extends EngineTestCase
{
    public function test_the_tool_removes_the_reaction(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$actor]);
        $message = $inboxes->createMessage($inbox->id, body: 'Hello');

        $inboxes->addReaction($inbox->id, $message->id, Reaction::ThumbsUp);

        $arguments = [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'reaction' => Reaction::ThumbsUp->value,
        ];

        JournalServer::tool(RemoveMessageReactionTool::class, $arguments)->assertHasNoErrors();

        $this->assertDatabaseCount('message_reactions', 0);
    }
}
