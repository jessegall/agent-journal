<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(CommentsDomain::class)]
#[TestSubject(TaskOverviewTool::class)]
final class CommentsInTaskOverviewTest extends EngineTestCase
{
    use CopiesRecords;
    use SeedsInbox;

    public function test_its_comments_come_whole_with_their_answers(): void
    {
        $this->actor();
        $task = $this->task();
        $comment = $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new('Keep the old port.', "task:{$task->id}"),
        ));

        $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new('It stays.', "task:{$task->id}"),
            new Some($comment->id),
        ));

        JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
            ->assertSee(['Keep the old port.', '"answers":[{', 'It stays.']);
    }

    public function test_the_last_of_more_comments_than_one_query_reads_still_comes(): void
    {
        $this->actor();
        $task = $this->task();
        $comment = $this->dispatch(new CreateCommentCommand(
            CreateCommentData::new('A remark.', "task:{$task->id}"),
        ));

        $copies = $this->copyRecord('comments', $comment->id, 500);

        $this->rewrite(end($copies), 'The last remark.');

        JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])
            ->assertHasNoErrors()
            ->assertSee('The last remark.');
    }

    /**
     * Gives a copy its own words.
     */
    #[WritesRecords('a copy of a comment that has to be told apart from the others')]
    private function rewrite(string $commentId, string $text): void
    {
        DB::table('comments')->where('id', $commentId)->update(['text' => $text]);
    }

    /**
     * An open task that comes from the messages.
     *
     * @param  list<string>  $messageIds
     */
    private function task(array $messageIds = []): TaskResource
    {
        return $this->dispatch(new CreateTaskCommand(
            CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.', messages: $messageIds),
        ));
    }
}
