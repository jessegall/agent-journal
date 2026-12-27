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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(CommentsDomain::class)]
#[TestSubject(TaskOverviewTool::class)]
final class CommentsInTaskOverviewTest extends EngineTestCase
{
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
