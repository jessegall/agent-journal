<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Resources\CommentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[ToolTest(DeleteCommentTool::class)]
final class DeleteCommentToolTest extends EngineTestCase
{
    use SeedsBookmarks;
    use SeedsInbox;

    public function test_the_comment_goes(): void
    {
        $comment = $this->comment();

        JournalServer::tool(DeleteCommentTool::class, ['comment' => $comment->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_a_comment_on_a_chat_the_caller_may_not_open_is_refused(): void
    {
        $this->actor();

        $chat = RecordReference::to(Inbox::class, $this->inboxWith($this->actor())->id);
        $comment = $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Only for us', $chat->toText())));

        $this->actor();

        JournalServer::tool(DeleteCommentTool::class, ['comment' => $comment->id])->assertHasErrors();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'text' => 'Only for us']);
    }

    private function comment(): CommentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateCommentCommand(
                CreateCommentData::new(text: 'This needs a test.', record: 'bookmark:01JAAAAAAAAAAAAAAAAAAAAAAA'),
            ),
        );
    }
}
