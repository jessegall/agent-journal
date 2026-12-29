<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Tests\Support\CommentsOnBookmark;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateCommentTool::class)]
final class UpdateCommentToolTest extends EngineTestCase
{
    use CommentsOnBookmark;
    use SeedsAccounts;
    use SeedsInbox;

    private const string NEW_TEXT = 'This needs two tests.';

    public function test_the_comment_changes(): void
    {
        $comment = $this->comment();

        JournalServer::tool(UpdateCommentTool::class, [
            'comment' => $comment->id,
            'text' => self::NEW_TEXT,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'text' => self::NEW_TEXT,
        ]);
    }

    public function test_a_comment_on_a_chat_the_caller_may_not_open_is_refused(): void
    {
        $this->actor();

        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);
        $comment = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Only for us', $chat->toText())));

        $this->actor();

        $change = [
            'comment' => $comment->id,
            'text' => 'Changed',
        ];

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(UpdateCommentTool::class, $change)
            ->assertHasErrors());

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'text' => 'Only for us']);

        JournalServer::tool(UpdateCommentTool::class, $change)->assertHasNoErrors();
    }
}
