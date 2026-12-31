<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ConfirmTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\TaskOverviewTool;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateTaskTool::class)]
final class UpdateTaskToolTest extends EngineTestCase
{
    use SeedsTasks;

    private const string TITLE = 'Fix the socket';

    public function test_the_status_and_outcome_change(): void
    {
        $task = $this->task();

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => 'completed',
            'outcome' => 'Fixed.',
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'completed',
            'outcome' => 'Fixed.',
            'title' => self::TITLE,
        ]);
    }

    public function test_a_confirmed_update_keeps_the_resolved_task_id(): void
    {
        foreach (['task:', ''] as $prefix) {
            $task = $this->task();
            $given = "{$prefix}{$task->id}";
            $confirmationId = (string) Str::freezeUlids();

            JournalServer::tool(UpdateTaskTool::class, [
                'task' => $given,
                'status' => TaskStatus::Blocked->value,
                'reason' => 'Waiting for an owner.',
            ])
                ->assertHasNoErrors()
                ->assertSee("\"confirm\":\"{$confirmationId}\"");

            Str::createUlidsNormally();

            JournalServer::tool(ConfirmTool::class, [
                'id' => $confirmationId,
                'answer' => 'The owner will review it.',
            ])->assertHasNoErrors();

            $this->assertDatabaseHas('task_logs', [
                'task_id' => $task->id,
                'text' => 'The owner will review it.',
            ]);

            $this->assertDatabaseHas('tasks', [
                'id' => $task->id,
                'status' => TaskStatus::Blocked->value,
            ]);
        }
    }

    public function test_a_call_that_needs_confirming_refuses_a_number_in_place_of_the_id(): void
    {
        $task = $this->task();

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => (string) $task->number,
            'status' => TaskStatus::Blocked->value,
            'reason' => 'Waiting for an owner.',
        ])->assertHasErrors();
    }

    public function test_a_block_without_an_opener_explains_the_choices(): void
    {
        $task = $this->task();

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => 'blocked',
            'reason' => 'Waiting for task:123.',
        ])
            ->assertHasNoErrors()
            ->assertSee('Set it to testing.')
            ->assertSee('whose decision does it wait for?')
            ->assertSee('Name task:123 in waitsFor.');

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => 'blocked',
            'reason' => 'Nobody knows.',
        ])
            ->assertHasNoErrors()
            ->assertSee('Set it to testing.')
            ->assertDontSee('in waitsFor.');

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
            'status' => TaskStatus::Blocked->value,
        ]);
    }

    public function test_the_overview_of_a_started_task_arrives_whole_as_that_of_its_own_tool_does(): void
    {
        $metadata = array_map(
            fn (string $tool): array => $this->app->make($tool)->toArray()['_meta'],
            [UpdateTaskTool::class, TaskOverviewTool::class],
        );

        $this->assertSame(
            [[...WholeOutput::MAX_SIZE_META, ...AlwaysLoaded::META], WholeOutput::MAX_SIZE_META],
            $metadata,
        );
    }

    public function test_a_task_started_after_it_was_read_comes_short(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: 'It drips.')));

        JournalServer::tool(TaskOverviewTool::class, ['task' => $task->id])->assertSee('It drips.');

        JournalServer::tool(UpdateTaskTool::class, [
            'task' => $task->id,
            'status' => TaskStatus::Started->value,
        ])
            ->assertHasNoErrors()
            ->assertSee(__('tasks.mcp.tools.update.held'))
            ->assertDontSee('It drips.');
    }

    public function test_a_task_started_comes_whole_when_it_was_not_read_since_a_compaction_or_changed_since(): void
    {
        $agent = $this->actor();

        $unread = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: 'It drips.')));
        $forgotten = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Paint it', brief: 'It peels.')));
        $changed = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Oil it', brief: 'It creaks.')));

        $start = static fn (string $taskId) => JournalServer::tool(
            UpdateTaskTool::class,
            [
                'task' => $taskId,
                'status' => TaskStatus::Started->value,
            ],
        )->assertHasNoErrors()->assertDontSee(__('tasks.mcp.tools.update.held'));

        $start($unread->id)->assertSee('It drips.');

        JournalServer::tool(TaskOverviewTool::class, ['task' => $forgotten->id]);

        $this->dispatch(new ListenHookCommand($agent->actorId(), HookCall::ofHookType(HookType::SessionStarted)));

        $start($forgotten->id)->assertSee('It peels.');

        JournalServer::tool(TaskOverviewTool::class, ['task' => $changed->id]);

        $this->dispatch(new CreateTaskLogCommand($changed->id, CreateTaskLogData::new(text: 'The hinge is bent.')));

        $start($changed->id)->assertSee(['It creaks.', 'The hinge is bent.']);
    }
}
