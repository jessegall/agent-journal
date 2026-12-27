<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Mcp\Tools\AddMessageReactionTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddMessageReactionTool::class)]
final class AddMessageReactionToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_tool_adds_the_reaction(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Team', [$actor]);
        $report = str_repeat('The page keeps its place. ', 20);
        $message = $inboxes->send($inbox->id, $report);

        $arguments = [
            'inbox' => $inbox->id,
            'message' => $message->id,
            'reaction' => Reaction::ThumbsUp->value,
        ];

        JournalServer::tool(AddMessageReactionTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee($message->id)
            ->assertDontSee($report);

        $this->assertDatabaseHas('message_reactions', [
            'message_id' => $message->id,
            'reaction' => '👍',
        ]);
    }
}
