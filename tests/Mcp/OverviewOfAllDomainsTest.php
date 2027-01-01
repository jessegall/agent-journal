<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\ShortList;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Overview\JournalOverviewSection;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CopiesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\ToolQueries\SentQueries;

#[TestSubject(ReadOverviewTool::class)]
final class OverviewOfAllDomainsTest extends EngineTestCase
{
    use CopiesRecords;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_it_gives_the_agent_its_instructions_memories_tasks_and_waiting_messages_and_what_to_do_next(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $instruction = CreateUserInstructionData::new('Names', 'Name things plainly.');

        $this->dispatch(new CreateUserInstructionCommand($instruction));
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Task of the user', brief: 'Do it.')));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$user, $agent]);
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

    public function test_an_overview_keeps_every_memory_whole_and_counts_the_tasks_it_does_not_name(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();

        $this->writeTasks($agent, TaskStatus::Testing, 50);
        $this->writeTasks($agent, TaskStatus::Open, 97);
        $this->writeTasks($agent, TaskStatus::Started, 3);

        $permanent = $this->asActor($agent, $this->rememberMuch(...));
        $text = $this->asActor($agent, $this->overviewText(...));

        $this->assertGreaterThan(60_000, strlen($text));
        $this->assertStringContainsString($permanent, $text);
        $this->assertSame(60, preg_match_all('/^- Memory \d+/m', $text));
        $this->assertSame(2, substr_count($text, ', '.TaskStatus::Started->label()));
        $this->assertSame(ShortList::LIMIT, substr_count($text, ', '.TaskStatus::Testing->label()));
        $this->assertStringContainsString(trans_choice('tasks.overview.left_out', 147 - ShortList::LIMIT), $text);
        $this->assertStringEndsWith(__('agents.overview.next'), $text);
        $meta = $this->app->make(ReadOverviewTool::class)->toArray()['_meta'];

        $this->assertSame([...WholeOutput::MAX_SIZE_META, ...AlwaysLoaded::META], $meta);
    }

    public function test_what_the_agent_works_on_and_keeps_stands_above_the_rest(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();

        $this->writeTasks($agent, TaskStatus::Started, 1);
        $this->writeTasks($agent, TaskStatus::Open, 1);
        $memory = CreateMemoryData::new('Ask first.', weight: 1);
        $this->asActor($agent, fn () => $this->dispatch(new CreateMemoryCommand($memory)));

        preg_match_all('/^## (.+)$/m', $this->asActor($agent, $this->overviewText(...)), $headings);

        $next = trim(Str::between(__('agents.overview.next'), '## ', "\n"));

        $this->assertSame(
            [
                __('agents.overview.plain_language'),
                __('tasks.overview.focus'),
                __('agents.overview.goals_heading').' · 2',
                __('memory.overview.heading'),
                __('tasks.overview.heading'),
                $next,
            ],
            $headings[1],
        );
    }

    public function test_the_first_messages_that_wait_are_named_and_the_others_counted(): void
    {
        $user = $this->actor();
        $agent = $this->terminalAgent();
        $inbox = $this->openInbox('Talk', [$user, $agent]);
        $inboxes = $this->domain(InboxesApi::class);
        $leftOut = trans_choice('agents.overview.messages_left_out', 1);

        foreach (range(1, 20) as $number) {
            $inboxes->send($inbox->id, "Message {$number}");
        }

        $this->assertStringNotContainsString($leftOut, $this->asActor($agent, $this->overviewText(...)));

        $inboxes->send($inbox->id, 'One more');

        $this->assertStringContainsString($leftOut, $this->asActor($agent, $this->overviewText(...)));
    }

    /**
     * The text the tool gives the acting agent.
     */
    private function overviewText(): string
    {
        $tool = $this->app->make(ReadOverviewTool::class);

        return $this->app->make(SentQueries::class)->during(
            $tool,
            static fn (): string => (string) $tool->handle(new Request())->content(),
        );
    }

    /**
     * Sixty long memories of the acting agent, by the text of the permanent one.
     */
    private function rememberMuch(): string
    {
        $permanent = str_pad('Never publish from here.', 900, ' Ask first.');

        $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new($permanent, weight: 5, status: MemoryStatus::Permanent)),
        );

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

    public function test_the_overview_holds_no_instructions_when_a_domain_teaches_the_journal(): void
    {
        $this->actor();

        $this->assertSame([], $this->app->make(JournalOverviewSection::class)->linesFor($this->terminalAgent()));
    }
}
