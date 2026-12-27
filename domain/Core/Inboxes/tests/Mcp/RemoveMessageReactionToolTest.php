<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Mcp\Tools\RemoveMessageReactionTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveMessageReactionTool::class)]
final class RemoveMessageReactionToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_tool_removes_the_reaction(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$actor]);
        $message = $inboxes->send($inbox->id, 'Hello');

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
