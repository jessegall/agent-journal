<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Commands\NoteTaskWake\NoteTaskWakeCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteTaskWakeCommand::class)]
final class NoteTaskWakeTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_only_the_started_tasks_of_the_agent_are_marked(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $started = $this->taskFor($agent)->id;
        $open = $this->taskFor($agent, 'Fix the plug')->id;
        $command = new UpdateTaskCommand($started, UpdateTaskData::fromTaskStatus(TaskStatus::Started));
        $this->asActor($agent, fn () => $this->dispatch($command));

        $this->dispatch(new NoteTaskWakeCommand($agent->actorId()));

        $this->assertTrue($this->taskNow($started)->is_woken);
        $this->assertFalse($this->taskNow($open)->is_woken);
    }
}
