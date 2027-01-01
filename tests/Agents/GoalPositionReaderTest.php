<?php

declare(strict_types=1);

namespace Tests\Agents;

use Acme\TestLibrary\Loans\Commands\CreateLoan\CreateLoanCommand;
use Acme\TestLibrary\Loans\Commands\GiveLoan\GiveLoanCommand;
use Acme\TestLibrary\Loans\Commands\ReleaseLoansOf\ReleaseLoansOfCommand;
use Acme\TestLibrary\Loans\Commands\RequestLoan\RequestLoanCommand;
use Acme\TestLibrary\Loans\Data\CreateLoanData;
use Acme\TestLibrary\Loans\Data\GiveLoanData;
use Acme\TestLibrary\Loans\Data\RequestLoanData;
use Acme\TestLibrary\Loans\Dto\LoanGoal;
use Acme\TestLibrary\Loans\LoansDomain;
use Acme\TestLibrary\Loans\Mcp\Tools\PositionLoansTool;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Shelves\Commands\CreateShelf\CreateShelfCommand;
use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\ShelvesDomain;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Exceptions\TooManyGoalTargets;
use Domain\Core\Agents\Support\GoalPositionReader;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Tests\Support\CallsHooksWithTasks;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(GoalPositionReader::class)]
final class GoalPositionReaderTest extends EngineTestCase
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

    public function test_a_reply_and_a_started_task_come_before_a_loan_until_both_are_done(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $loanId = $this->givenLoan($agent, 'Odes');
        $taskId = $this->startedTaskOf($agent);
        [$inboxId, $messageId] = $this->ask($agent);
        $goal = $this->goalOf($loanId);

        $before = $this->positions()->read($goal)->get();

        $this->asActor($agent, fn (): mixed => $this->domain(InboxesApi::class)
            ->send($inboxId, 'Yes.', new Some($messageId)));
        $this->finish($agent, $taskId);

        $after = $this->positions()->read($goal)->get();

        $this->assertSame(2, $before->ahead);
        $this->assertStringStartsWith('answering ', $before->current->get()->doing);
        $this->assertStringContainsString('in "Receipts"', $before->current->get()->doing);
        $this->assertSame(0, $after->ahead);
        $this->assertSame('working on Loan · Odes', $after->current->get()->doing);
    }

    public function test_one_who_cannot_read_the_chat_sees_only_what_it_may_and_never_the_next_work(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $loanId = $this->givenLoan($agent, 'Odes');
        $this->startedTaskOf($agent);
        $this->ask($agent);
        $stranger = $this->newActor();
        $goal = $this->goalOf($loanId);

        $seen = $this->asActor($stranger, fn () => $this->positions()->read($goal))->get();

        $this->assertSame(1, $seen->ahead);
        $this->assertTrue($seen->current->isEmpty());
    }

    public function test_a_loan_that_changed_hands_has_no_position(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $loanId = $this->givenLoan($agent, 'Odes');
        $goal = $this->goalOf($loanId);

        $this->dispatch(new ReleaseLoansOfCommand($agent->actorId()));

        $this->assertTrue($this->positions()->read($goal)->isEmpty());
    }

    public function test_the_tool_says_each_loan_held_and_leaves_out_one_that_is_missing(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $loanId = $this->givenLoan($agent, 'Odes');

        $response = JournalServer::tool(PositionLoansTool::class, ['loans' => [$loanId, (string) Str::ulid()]]);

        $response->assertHasNoErrors()->assertSee('Loan · Odes · 0 ahead');
    }

    public function test_five_hundred_and_one_loans_ahead_are_counted_in_one_query(): void
    {
        $this->actor();
        $holderId = (string) Str::ulid();
        $this->heldLoans([$holderId], count: 501, priority: 30);
        $last = $this->heldLoans([$holderId], count: 1, priority: 10);

        $queries = $this->queriesOn('test_library_loans', function () use ($last, &$position): void {
            $position = $this->positions()->read($last[0])->get();
        });

        $this->assertCount(1, $queries);
        $this->assertSame(501, $position->ahead);
    }

    public function test_forty_holders_are_read_with_one_query_for_each_kind(): void
    {
        $this->actor();
        $holderIds = array_map(static fn (): string => (string) Str::ulid(), range(1, 40));
        $goals = $this->heldLoans($holderIds, count: 40, priority: 20);

        $loanQueries = [];
        $taskQueries = $this->queriesOn('tasks', function () use ($goals, &$loanQueries, &$positions): void {
            $loanQueries = $this->queriesOn('test_library_loans', function () use ($goals, &$positions): void {
                $positions = $this->positions()->readMany($goals);
            });
        });

        $this->assertCount(1, $loanQueries);
        $this->assertCount(1, $taskQueries);
        $this->assertCount(40, $positions);
    }

    public function test_one_read_takes_no_goals_a_hundred_but_not_a_hundred_and_one(): void
    {
        $this->actor();
        $goals = $this->heldLoans([(string) Str::ulid()], count: 101, priority: 20);

        $none = $this->queriesOn('test_library_loans', fn () => $this->positions()->readMany([]));
        $hundred = $this->positions()->readMany(array_slice($goals, 0, 100));

        $this->assertSame([], $none);
        $this->assertCount(100, $hundred);
        $this->expectException(TooManyGoalTargets::class);

        $this->positions()->readMany($goals);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [ShelvesDomain::class, LoansDomain::class];
    }

    private function positions(): Contracts\GoalPositionReader
    {
        return $this->app->make(Contracts\GoalPositionReader::class);
    }

    /**
     * The loan as the goal its holder has now.
     */
    private function goalOf(string $loanId): GoalItem
    {
        $loan = Loan::query()->whereKey($loanId)->sole();

        return LoanGoal::of($loan)->item;
    }

    /**
     * Loans held by the actors, one after the other, as their goals.
     *
     * @param  list<string>  $holderIds
     * @return list<GoalItem>
     */
    #[WritesRecords('giving that many loans one by one takes longer than a test has')]
    private function heldLoans(array $holderIds, int $count, int $priority): array
    {
        $shelf = $this->dispatch(new CreateShelfCommand(CreateShelfData::new('Poetry')));
        $owner = $this->actor();
        $rows = [];

        foreach (range(0, $count - 1) as $number) {
            $rows[] = [
                'id' => (string) Str::ulid(),
                'actor_id' => $owner->actorId(),
                'shelf_id' => $shelf->id,
                'title' => "Book {$number}",
                'is_requested' => true,
                'holder_actor_id' => $holderIds[$number % count($holderIds)],
                'holder_revision' => 1,
                'priority' => $priority,
            ];
        }

        DB::table('test_library_loans')->insert($rows);

        $goals = [];

        foreach (array_chunk(array_column($rows, 'id'), QueryLimit::RECORD_LIMIT) as $ids) {
            $loans = Loan::query()->whereKey($ids)->limit(count($ids))->get();

            array_push($goals, ...$loans->map(static fn (Loan $loan): GoalItem => LoanGoal::of($loan)->item)->values()->all());
        }

        return $goals;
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
     * The id of a task the agent has and started.
     */
    private function startedTaskOf(Actor $agent): string
    {
        $taskId = $this->taskFor($agent)->id;
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));

        return $taskId;
    }

    /**
     * The agent completes the task.
     */
    private function finish(Actor $agent, string $taskId): void
    {
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        $this->asActor($agent, fn (): mixed => $this->dispatch($command));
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
