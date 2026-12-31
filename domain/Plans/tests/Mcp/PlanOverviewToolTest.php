<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\PlanOverviewTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanOverviewTool::class)]
final class PlanOverviewToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_plan_comes_with_its_messages_and_the_title_and_status_of_each_task_but_no_task_brief(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $message = $inboxes->send($chat->id, 'Please ship it this week.');

        $plan = $this->dispatch(new CreatePlanCommand(
            CreatePlanData::new(title: 'Ship it', brief: 'Release 6.', messages: [$message->id]),
        ));

        $phase = $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );

        foreach ([
            'Fix the socket' => TaskStatus::Completed,
            'Ship the fix' => TaskStatus::Testing,
            'Write the notes' => TaskStatus::Cancelled,
        ] as $title => $status) {
            $task = $this->dispatch(new CreateTaskCommand(
                CreateTaskData::new(title: $title, brief: 'The port is wrong.'),
            ));

            $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
            $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(status: $status, outcome: 'Checked.')));

            $lines[] = [
                'task' => "task:{$task->id}",
                'number' => $task->number,
                'title' => $title,
                'status' => $status->value,
            ];
        }

        $phases = json_encode([[
            'title' => 'Build',
            'goal' => 'It runs.',
            'progress' => '1 done · 1 testing · 2',
            'tasks' => $lines,
        ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        DB::enableQueryLog();

        JournalServer::tool(PlanOverviewTool::class, ['plan' => $plan->id])
            ->assertHasNoErrors()
            ->assertSee([
                'Release 6.',
                'It runs.',
                'Please ship it this week.',
                "message:{$message->id}",
                '"progress":"1 done · 1 testing · 2"',
                '"title":"Fix the socket","status":"completed"',
                '"title":"Ship the fix","status":"testing"',
                '"title":"Write the notes","status":"cancelled"',
                "\"phases\":{$phases}",
            ])
            ->assertDontSee('The port is wrong.');

        $taskReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_contains($query['query'], 'from "tasks"'),
        );

        $this->assertCount(1, $taskReads);
    }
}
