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
use Domain\Core\Inboxes\Mcp\Tools\AddMessageReactionTool;

#[Tests(AddMessageReactionTool::class)]
final class AddMessageReactionToolTest extends EngineTestCase
{
    public function test_the_tool_adds_the_reaction(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$actor]);
        $message = $inboxes->createMessage($actor, $inbox->id, CreateMessageData::from(['body' => 'Hello']));

        $arguments = [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'reaction' => Reaction::ThumbsUp->value,
        ];

        JournalServer::tool(AddMessageReactionTool::class, $arguments)->assertHasNoErrors();

        $this->assertDatabaseHas('message_reactions', ['message_id' => $message->id, 'reaction' => '👍']);
    }
}
