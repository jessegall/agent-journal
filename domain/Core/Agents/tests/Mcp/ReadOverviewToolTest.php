<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Commands\UpdateRule\UpdateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Data\UpdateRuleData;
use Domain\Rules\Enums\RuleStatus;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadOverviewTool::class)]
final class ReadOverviewToolTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_it_gives_the_agent_its_rules_memories_tasks_and_waiting_messages_and_what_to_do_next(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $rule = $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Name things plainly.')));

        $this->dispatch(new UpdateRuleCommand($rule->id, UpdateRuleData::new(status: RuleStatus::Active)));
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Task of the user', brief: 'Do it.')));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $agent]);
        $message = $inboxes->send($inbox->id, 'Are you there?');

        $this->asActor($agent, function () use ($message): void {
            $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Ask before a push.', weight: 5)));
            $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Task of the agent', brief: 'Do it.')));

            JournalServer::tool(ReadOverviewTool::class)
                ->assertHasNoErrors()
                ->assertSee([
                    'Name things plainly.',
                    'Ask before a push.',
                    'Task of the agent',
                    $message->id,
                    __('agents.overview.next'),
                ])
                ->assertDontSee('Task of the user');
        });
    }

    public function test_an_agent_with_nothing_to_know_only_reads_what_to_do_next(): void
    {
        $this->actor();

        $this->asActor(
            $this->agentActor(),
            fn () => JournalServer::tool(ReadOverviewTool::class)->assertSee(__('agents.overview.next')),
        );
    }

    public function test_tasks_it_leaves_out_are_counted_with_where_to_read_them(): void
    {
        $agent = $this->agentActor();
        $actorId = $agent->actorId();
        $now = now();
        $tasks = DB::table('tasks');
        $lastNumber = (int) $tasks->max('number');
        $openTasks = [];

        foreach (range(1, 52) as $offset) {
            $number = $lastNumber + $offset;
            $openTasks[] = [
                'id' => (string) Str::ulid(),
                'actor_id' => $actorId,
                'holder_actor_id' => $actorId,
                'holding' => TaskHolding::Held->value,
                'number' => $number,
                'title' => "Task {$number}",
                'status' => TaskStatus::Open->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $tasks->insert($openTasks);
        $leftOut = __('tasks.overview.left_out', ['count' => 2, 'status' => TaskStatus::Open->label()]);

        $this->asActor(
            $agent,
            fn () => JournalServer::tool(ReadOverviewTool::class)->assertSee($leftOut),
        );
    }
}
