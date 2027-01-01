<?php

declare(strict_types=1);

namespace Tests\Agents;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\PauseLoan\PauseLoanCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\PauseLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Overview\Dto\OverviewText;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Overview\GoalOverviewSection;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(GoalOverviewSection::class)]
final class GoalOverviewSectionTest extends EngineTestCase
{
    use CallsHooksWithTasks;
    use CountsDatabaseQueries;
    use MigratesFixtures;
    use SeedsOnlineAgents;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new ShelvesDomain()->migrations());
        $this->migrateFixtures(new LoansDomain()->migrations());
    }

    public function test_an_agent_without_goals_has_no_list(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();

        $this->assertSame([], $this->linesFor($agent));
    }

    public function test_one_goal_is_named_with_its_state_and_priority(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->startedTaskOf($agent, 'Check receipts');

        $text = OverviewText::of($this->app->make(GoalOverviewSection::class), $agent)->text();

        $this->assertStringContainsString('## Goals · 1', $text);
        $this->assertStringContainsString("\"Check receipts\" (task:{$taskId}) · Started · 20", $text);
    }

    public function test_twenty_goals_are_listed_and_one_more_is_counted_with_the_tool_that_lists_it(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();

        foreach (range(1, 20) as $number) {
            $this->taskFor($agent, "Task {$number}");
        }

        $atTwenty = $this->linesFor($agent);
        $this->taskFor($agent, 'Task 21');
        $atTwentyOne = $this->linesFor($agent);

        $this->assertCount(20, $atTwenty);
        $this->assertCount(21, $atTwentyOne);
        $this->assertSame('1 more · tasks_index', $atTwentyOne[20]);
    }

    public function test_what_is_owed_comes_first_and_a_paused_goal_says_why(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $loanId = $this->givenLoan($agent, 'Odes');
        $this->dispatch(new PauseLoanCommand($loanId, PauseLoanData::new("Waiting for Lin's approval")));
        $this->startedTaskOf($agent, 'Check receipts');
        [$inboxId, $messageId] = $this->ask($agent);

        $lines = $this->linesFor($agent);

        $this->assertStringStartsWith('Required · Answer ', $lines[0]);
        $this->assertStringContainsString("(inbox:{$inboxId}, message:{$messageId}) · ", $lines[0]);
        $this->assertStringContainsString('tool use', $lines[0]);
        $this->assertStringContainsString('Check receipts', $lines[1]);
        $this->assertStringContainsString("(test_library_loan:{$loanId}) · Waiting for Lin's approval · 20", $lines[2]);
    }

    public function test_the_list_is_in_the_overview_after_a_compaction(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $this->startedTaskOf($agent, 'Check receipts');

        $this->callHook($agent, 'SessionStart', ToolType::Other, ['source' => 'compact']);

        $this->asActor($agent, fn () => JournalServer::tool(ReadOverviewTool::class, []))
            ->assertSee('Goals · 1');
    }

    public function test_the_goals_of_a_kind_that_is_off_fall_away(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $loanId = $this->givenLoan($agent, 'Odes');
        $this->startedTaskOf($agent, 'Check receipts');

        $config = $this->app->make(Repository::class);
        $config->set('journal.domains', array_values(array_diff(
            $config->get('journal.domains'),
            [ShelvesDomain::class, LoansDomain::class],
        )));
        $this->restartDomains();

        $lines = implode("\n", $this->linesFor($agent));

        $this->assertStringNotContainsString($loanId, $lines);
        $this->assertStringContainsString('Check receipts', $lines);
    }

    public function test_twenty_one_loans_are_read_in_one_go(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();

        $this->holdLoans($agent, 21);

        $queries = $this->queriesOn('test_library_loans', fn () => $this->linesFor($agent));
        $lines = $this->linesFor($agent);

        $this->assertCount(1, $queries);
        $this->assertCount(21, $lines);
        $this->assertSame('1 more · test_library_loans_index', $lines[20]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }

    /**
     * The lines of the list for the agent.
     *
     * @return list<string>
     */
    private function linesFor(Actor $agent): array
    {
        return $this->app->make(GoalOverviewSection::class)->linesFor($agent);
    }

    /**
     * The id of a task the agent has and started.
     */
    private function startedTaskOf(Actor $agent, string $title): string
    {
        $taskId = $this->taskFor($agent, $title)->id;
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));

        return $taskId;
    }

    /**
     * Gives the agent that many loans.
     */
    #[WritesRecords('giving that many loans one by one takes longer than a test has')]
    private function holdLoans(Actor $agent, int $count): void
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $owner = $this->actor();

        $rows = array_map(static fn (int $number): array => [
            'id' => (string) Str::ulid(),
            'actor_id' => $owner->actorId(),
            'shelf_id' => $shelf->id,
            'title' => "Book {$number}",
            'is_requested' => true,
            'holder_actor_id' => $agent->actorId(),
            'holder_revision' => 1,
            'priority' => 20,
        ], range(1, $count));

        DB::table('test_library_loans')->insert($rows);
    }

    /**
     * The id of a loan of the book the agent was given.
     */
    private function givenLoan(Actor $agent, string $title): string
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $loan = $this->dispatch(new CreateLoanCommand(CreateLoanData::new($shelf->id, $title)));

        $this->dispatch(new RequestLoanCommand($loan->id, RequestLoanData::new(20)));
        $this->dispatch(new GiveLoanCommand($loan->id, GiveLoanData::new($agent->actorId())));

        return $loan->id;
    }

    /**
     * The user writes to the agent during its turn, and the agent is shown it.
     *
     * @return array{string, string}
     */
    private function ask(Actor $agent): array
    {
        $inbox = $this->openInbox('Receipts', [$this->actor(), $agent]);

        $this->workInRun($agent, $inbox->id);

        $messageId = $this->domain(InboxesApi::class)->send($inbox->id, 'Does the total include tax?')->id;
        $read = new ReadMessagesCommand([$inbox->id], [$messageId => 1]);

        $this->asActor($agent, fn (): mixed => $this->dispatch($read));
        $this->requestTool($agent, ToolType::Shell);

        return [$inbox->id, $messageId];
    }
}
