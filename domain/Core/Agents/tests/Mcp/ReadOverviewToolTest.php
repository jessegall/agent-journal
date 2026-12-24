<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Overview\OverviewReader;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\States\MemoryRootState;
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
use Tests\Support\Attributes\WritesRecords;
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

        $this->writeTasks($agent, TaskStatus::Open, 52);

        $leftOut = __('tasks.overview.left_out', ['count' => 2, 'status' => TaskStatus::Open->label()]);

        $this->asActor(
            $agent,
            fn () => JournalServer::tool(ReadOverviewTool::class)->assertSee($leftOut),
        );
    }

    public function test_an_overview_of_many_tasks_and_memories_stays_within_the_limit_with_the_instructions_whole(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();
        $instructions = $this->app->make(InstructionComposer::class)->textFor($agent);

        $this->dispatch(new UpdateSettingCommand(MemoryRootState::OVERVIEW_MEMORY_LIMIT, 60));
        $this->writeTasks($agent, TaskStatus::Testing, 50);
        $this->writeTasks($agent, TaskStatus::Open, 97);
        $this->writeTasks($agent, TaskStatus::Started, 3);

        $permanent = $this->asActor($agent, $this->rememberMuch(...));
        $text = $this->asActor($agent, $this->overviewText(...));

        $this->assertLessThanOrEqual(OverviewReader::BYTES_LIMIT, strlen($text));
        $this->assertStringContainsString($instructions, $text);
        $this->assertStringContainsString($permanent, $text);
        $this->assertStringContainsString(__('agents.overview.next'), $text);
        $this->assertSame(3, substr_count($text, ', '.TaskStatus::Started->label()));
        $this->assertSame(3, substr_count($text, ', '.TaskStatus::Testing->label()));
        $this->assertSame(10, substr_count($text, ', '.TaskStatus::Open->label()));
        $this->assertStringContainsString($this->leftOutTasks(TaskStatus::Testing, 47), $text);
        $this->assertStringContainsString($this->leftOutTasks(TaskStatus::Open, 87), $text);
        $this->assertMatchesRegularExpression('/^- Lighter ones left out: \d+/m', $text);
    }

    public function test_an_overview_that_fits_leaves_out_nothing(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();

        $this->writeTasks($agent, TaskStatus::Testing, 8);
        $this->writeTasks($agent, TaskStatus::Open, 12);

        $text = $this->asActor($agent, $this->overviewText(...));

        $this->assertSame(8, substr_count($text, ', '.TaskStatus::Testing->label()));
        $this->assertSame(12, substr_count($text, ', '.TaskStatus::Open->label()));
        $this->assertStringNotContainsString($this->leftOutTasks(TaskStatus::Testing, 5), $text);
    }

    /**
     * The text the tool gives the acting agent.
     */
    private function overviewText(): string
    {
        return (string) $this->app->make(ReadOverviewTool::class)->handle()->content();
    }

    /**
     * The line that counts the tasks left out of the overview.
     */
    private function leftOutTasks(TaskStatus $status, int $count): string
    {
        return __('tasks.overview.left_out', [
            'count' => $count,
            'status' => $status->label(),
        ]);
    }

    /**
     * Sixty long memories of the acting agent, by the text of the permanent one.
     */
    private function rememberMuch(): string
    {
        $permanent = str_pad('Never publish from here.', 900, ' Ask first.');

        $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new($permanent, weight: 5, status: MemoryStatus::Permanent)));

        foreach (range(1, 59) as $number) {
            $text = str_pad("Fact {$number}.", 900, ' Look at the log.');

            $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new($text, weight: $number % 10)));
        }

        return $permanent;
    }

    /**
     * Tasks of the agent with a title of the usual length.
     */
    #[WritesRecords('more tasks than a test has time to make one by one')]
    private function writeTasks(Actor $agent, TaskStatus $status, int $count): void
    {
        $now = now();
        $lastNumber = (int) DB::table('tasks')->max('number');
        $tasks = [];

        foreach (range(1, $count) as $offset) {
            $number = $lastNumber + $offset;
            $tasks[] = [
                'id' => (string) Str::ulid(),
                'actor_id' => $agent->actorId(),
                'holder_actor_id' => $agent->actorId(),
                'holding' => TaskHolding::Held->value,
                'number' => $number,
                'title' => str_pad("Task {$number}", 120, ' that says what holds once it is done'),
                'status' => $status->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('tasks')->insert($tasks);
    }
}
