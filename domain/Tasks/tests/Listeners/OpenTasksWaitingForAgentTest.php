<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Listeners\OpenTasksWaitingForAgent;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenTasksWaitingForAgent::class)]
final class OpenTasksWaitingForAgentTest extends EngineTestCase
{
    use CallsHooksWithTasks;

    private AgentResource $parent;

    private AgentResource $child;

    private string $inboxId;

    private string $briefId;

    private string $taskId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([HandOutTasks::class, StartWithNotice::class, ReplyToMessage::class, DeliverNotice::class]);

        $this->actor();

        [$this->parent, $this->child, $this->inboxId, $this->briefId] = $this->assignedFamily();
        $this->taskId = $this->taskOf($this->parent, 'Ship the poster')->id;
    }

    public function test_the_answer_of_the_child_opens_the_task(): void
    {
        $this->blockOnChild();

        $this->asActor($this->child, fn (): string => $this->replyTo($this->inboxId, 'Done.', $this->briefId));

        $this->assertSame(TaskStatus::Open, $this->task()->status);
        $this->assertCount(0, $this->task()->waits);
    }

    public function test_a_question_of_the_child_and_a_message_of_the_parent_leave_it_blocked(): void
    {
        $this->blockOnChild();

        $this->asActor($this->child, fn (): string => $this->replyTo($this->inboxId, 'Which?', $this->briefId, true));
        $this->asActor($this->parent, fn (): string => $this->write($this->inboxId, 'The red one.'));

        $this->assertSame(TaskStatus::Blocked, $this->task()->status);
    }

    public function test_a_child_that_reported_already_is_nothing_to_wait_for(): void
    {
        $this->asActor($this->child, fn (): string => $this->replyTo($this->inboxId, 'Done.', $this->briefId));

        $this->expectException(TaskRefused::class);

        $this->blockOnChild();
    }

    /**
     * Has the parent block its task until the child answers.
     */
    private function blockOnChild(): void
    {
        $data = BlockTaskData::new('Waiting for the poster.', ["agent:{$this->child->id}"]);

        $this->asActor($this->parent, fn () => $this->dispatch(new BlockTaskCommand($this->taskId, $data)));
    }

    /**
     * The task as it stands now.
     */
    private function task(): Task
    {
        return Task::query()->findOrFail($this->taskId);
    }
}
