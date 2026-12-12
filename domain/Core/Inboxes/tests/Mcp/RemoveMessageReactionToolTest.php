<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;

#[Tests(RemoveMessageReactionTool::class)]
final class RemoveMessageReactionToolTest extends EngineTestCase
{
    public function test_the_tool_removes_the_reaction(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);
        $message = $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => 'Hello']));
        $inboxes->addReaction($actor, $inbox->id, $message->id, Reaction::ThumbsUp);

        $arguments = [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'reaction' => Reaction::ThumbsUp->value,
        ];

        JournalServer::tool(RemoveMessageReactionTool::class, $arguments)->assertHasNoErrors();

        $this->assertDatabaseCount('message_reactions', 0);
    }
}
