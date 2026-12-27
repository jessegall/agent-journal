<?php

declare(strict_types=1);

namespace Domain\Comments\Tests\Mcp;

use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Resources\CommentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsBookmarks;

#[ToolTest(UpdateCommentTool::class)]
final class UpdateCommentToolTest extends EngineTestCase
{
    use SeedsBookmarks;
    use SeedsInbox;

    private const string SAMPLE_CURRENT_NEEDS_TWO = 'This needs two tests.';

    public function test_the_comment_changes(): void
    {
        $comment = $this->comment();

        JournalServer::tool(UpdateCommentTool::class, [
            'comment' => $comment->id,
            'text' => self::SAMPLE_CURRENT_NEEDS_TWO,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'text' => self::SAMPLE_CURRENT_NEEDS_TWO,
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

        JournalServer::tool(UpdateCommentTool::class, $change)->assertHasErrors();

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
