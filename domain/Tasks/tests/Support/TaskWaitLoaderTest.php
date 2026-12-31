<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Contracts\TaskWaitContract;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\OpenTaskAtTime;
use Domain\Tasks\Support\Waits\TaskWaitLoader;
use Domain\Tasks\TaskFilters;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskWaitLoader::class)]
final class TaskWaitLoaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAskedMessages;

    public function test_a_task_names_the_task_and_the_time_it_waits_for(): void
    {
        Queue::fake([OpenTaskAtTime::class]);

        $awaited = $this->task()->id;
        $blocked = $this->task()->id;
        $until = now()->addHour()->startOfSecond()->toIso8601String();
        $this->dispatch(new BlockTaskCommand($blocked, BlockTaskData::new('Later.', ["task:{$awaited}"], $until)));

        [$task, $time] = $this->waitsOf($blocked);

        $this->assertSame(['task', $awaited, false, false], self::factsOf($task));
        $this->assertSame(['time', '-', false, false], self::factsOf($time));
        $this->assertSame($until, $time->until->getOrElse('-'));
    }

    public function test_a_task_waits_for_an_agent(): void
    {
        $blocked = $this->task()->id;
        $agent = $this->agentActor();
        $agentId = $this->domain(AgentsApi::class)->findMany(AgentFilters::forActors($agent->actorId()))->keys()->first();
        $this->dispatch(new BlockTaskCommand($blocked, BlockTaskData::new('Later.', ["agent:{$agentId}"])));

        [$wait] = $this->waitsOf($blocked);

        $this->assertSame(['agent', $agent->actorId(), false, false], self::factsOf($wait));
    }

    public function test_an_answer_an_agent_asked_in_a_chat_with_a_user_needs_the_user(): void
    {
        $this->seedChat();
        $message = $this->messageOf($this->other);
        $data = CreateTaskData::new(title: 'Ask first');
        $this->taskId = $this->asActor($this->other, fn () => $this->dispatch(new CreateTaskCommand($data)))->id;
        $this->asActor($this->other, fn () => $this->blockOn($message));

        [$wait] = $this->waitsOf($this->taskId);

        $this->assertSame(['message', $message, false, true], self::factsOf($wait));
    }

    public function test_an_answer_a_user_asked_of_an_agent_needs_no_user(): void
    {
        $this->seedChat();
        $message = $this->messageOf($this->writer);
        $this->blockOn($message);

        [$wait] = $this->waitsOf($this->taskId);

        $this->assertSame(['message', $message, false, false], self::factsOf($wait));
    }

    public function test_a_block_that_names_nothing_waits_for_a_user(): void
    {
        $blocked = $this->task()->id;
        $this->dispatch(new BlockTaskCommand($blocked, BlockTaskData::new('Stuck.')));

        [$wait] = $this->waitsOf($blocked);

        $this->assertSame(['user', '-', false, true], self::factsOf($wait));
    }

    public function test_a_met_wait_stays_while_the_task_waits_for_another(): void
    {
        $awaited = $this->task()->id;
        $other = $this->task()->id;
        $blocked = $this->task()->id;
        $data = BlockTaskData::new('Later.', ["task:{$awaited}", "task:{$other}"], opensWhen: OpensWhen::All);
        $this->dispatch(new BlockTaskCommand($blocked, $data));

        $this->dispatch(new UpdateTaskCommand($awaited, UpdateTaskData::new(status: TaskStatus::Completed)));

        $this->assertSame(
            [['task', $awaited, true, false], ['task', $other, false, false]],
            array_map(self::factsOf(...), $this->waitsOf($blocked)),
        );
    }

    public function test_the_waits_of_twenty_tasks_are_read_together(): void
    {
        $awaited = $this->task()->id;

        for ($made = 0; $made < 20; $made++) {
            $data = BlockTaskData::new('Later.', ["task:{$awaited}"]);
            $this->dispatch(new BlockTaskCommand($this->task()->id, $data));
        }

        $read = fn () => $this->domain(TasksApi::class)->findMany(TaskFilters::all()->limit(30)->withWaits());

        $this->assertCount(1, array_filter(
            $this->queriesOn('task_waits', $read),
            static fn (string $sql): bool => str_starts_with($sql, 'select * from "task_waits"'),
        ));
        $this->assertCount(20, $read()->filter(static fn ($task): bool => $task->waits() !== []));
    }

    public function test_the_waits_are_refused_when_they_were_not_asked_for(): void
    {
        $task = $this->domain(TasksApi::class)->findOrFailById($this->task()->id);

        $this->expectException(RelationNotSelected::class);

        $task->waits();
    }

    /**
     * @return list<TaskWaitContract>
     */
    private function waitsOf(string $taskId): array
    {
        $filters = TaskFilters::all()->only($taskId)->withWaits();

        return $this->domain(TasksApi::class)->findMany($filters)->firstOrFail()->waits();
    }

    /**
     * @return array{string, string, bool, bool}
     */
    private static function factsOf(TaskWaitContract $wait): array
    {
        return [$wait->type, $wait->recordId->getOrElse('-'), $wait->isMet, $wait->needsUser];
    }
}
