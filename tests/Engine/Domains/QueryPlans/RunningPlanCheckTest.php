<?php

declare(strict_types=1);

namespace Tests\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Contracts\SendingFile;
use App\Engine\Domains\QueryPlans\RunningPlanCheck;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Engine\RequestLog\Queries\QueryRecorder;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Settings\StoredSettingValues;
use Illuminate\Database\Connectors\PostgresConnector;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Mockery\MockInterface;
use Override;
use PDO;
use Psr\Log\LoggerInterface;
use Tests\Hooks\AgentCrowd;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RunningPlanCheck::class)]
final class RunningPlanCheckTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    private const string CALLER = 'domain/Tasks/src/Support/TrialReader.php';

    private const string TABLE = 'trial_plan_rows';

    private const string QUERY = 'select * from "trial_plan_rows" where "name" = ?';

    /**
     * @var LoggerInterface&MockInterface
     */
    private LoggerInterface $log;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->log = Mockery::spy(LoggerInterface::class);
        $this->app->instance(LoggerInterface::class, $this->log);
    }

    public function test_with_the_switch_off_no_query_is_added_and_nothing_waits_to_be_explained(): void
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, false));
        $this->app->forgetScopedInstances();
        $recorder = $this->app->build(QueryRecorder::class);
        $before = count($this->app->make(DeferredCallbackCollection::class));

        $questions = $this->questionsOf(function () use ($recorder): void {
            $recorder->start();
            $this->app->make(StoredSettingValues::class)->find(QueryLimit::SWITCH);
        });

        $this->assertCount(1, $questions);
        $this->assertCount($before, $this->app->make(DeferredCallbackCollection::class));
    }

    public function test_with_the_switch_on_a_query_of_the_code_waits_until_after_the_answer(): void
    {
        $sender = $this->countingSender();
        $this->heedingCheck($sender, $this->app->make('events'));
        $before = count($this->app->make(DeferredCallbackCollection::class));
        $this->app->forgetScopedInstances();

        $this->app->make(StoredSettingValues::class)->find(QueryLimit::SWITCH);

        $this->assertSame(1, $sender->asked);
        $this->assertCount($before + 1, $this->app->make(DeferredCallbackCollection::class));
    }

    public function test_the_same_query_a_hundred_times_asks_for_its_file_once(): void
    {
        $sender = $this->countingSender();
        $check = $this->heedingCheck($sender, new Dispatcher());

        for ($time = 0; $time < 100; $time++) {
            $check->note(new QueryExecuted(self::QUERY, ['name'], 0.0, DB::connection()));
        }

        $check->note(new QueryExecuted('select * from "tasks" where "id" in (?, ?)', ['1', '2'], 0.0, DB::connection()));
        $check->note(new QueryExecuted('select * from "tasks" where "id" in (?, ?, ?)', ['1', '2', '3'], 0.0, DB::connection()));

        $this->assertSame(2, $sender->asked);
    }

    public function test_a_hook_that_was_handled_before_asks_for_no_file(): void
    {
        [$agent] = $this->app->make(AgentCrowd::class)->gather(1, seed: 1);
        $this->dispatch(new PublishAgentFilesCommand(DriverRun::query()->pluck('actor_id')->all()));
        $sender = $this->countingSender();
        $this->heedingCheck($sender, $this->app->make('events'));
        $prompt = $agent->opening()[1];

        foreach ([1, 2] as $earlier) {
            $this->app->forgetScopedInstances();
            $this->withToken($agent->token)->postJson('/hooks/claude', $prompt)->assertOk();
        }

        $before = $sender->asked;
        $this->app->forgetScopedInstances();
        $this->withToken($agent->token)->postJson('/hooks/claude', $prompt)->assertOk();

        $this->assertGreaterThan(0, $before);
        $this->assertSame($before, $sender->asked);
    }

    public function test_a_read_of_a_large_table_with_no_index_gives_one_line_without_its_values_and_then_none(): void
    {
        $table = $this->largeTable();

        try {
            $this->lookAfterAnswer('secret-value');
            $this->lookAfterAnswer('another-value');
        } finally {
            $table->exec('drop table '.self::TABLE);
        }

        $this->log->shouldHaveReceived('warning')->once()->withArgs($this->isLineOfTheTable(...));
    }

    public function test_a_read_of_a_small_table_gives_no_line(): void
    {
        $check = $this->heedingCheck($this->countingSender(), new Dispatcher());

        $check->note(new QueryExecuted('select * from "tasks" where "complexity" = ?', ['3'], 0.0, DB::connection()));
        $this->app->make(DeferredCallbackCollection::class)->invoke();

        $this->log->shouldNotHaveReceived('warning');
    }

    /**
     * Whether the logged line names the table and the file, with the shape of the query and none of its values.
     *
     * @param  string  $line
     * @param  array<string, string>  $context
     */
    private function isLineOfTheTable(string $line, array $context): bool
    {
        return str_contains($line, self::TABLE.' (sequential) from '.self::CALLER)
            && $context === ['query' => self::QUERY]
            && ! str_contains($line.implode($context), '-value');
    }

    /**
     * Has a check of a process of its own look at the query with the value, as after an answer.
     */
    private function lookAfterAnswer(string $value): void
    {
        $check = $this->heedingCheck($this->countingSender(), new Dispatcher());
        $check->note(new QueryExecuted(self::QUERY, [$value], 0.0, DB::connection()));

        $this->app->make(DeferredCallbackCollection::class)->invoke();
    }

    /**
     * A check with the switch on, which follows the queries the dispatcher raises.
     */
    private function heedingCheck(SendingFile $sender, Dispatcher $events): RunningPlanCheck
    {
        $check = new RunningPlanCheck($events, $sender);
        $check->heed(true);

        return $check;
    }

    /**
     * Names one file as the sender of every query, and counts how often it was asked for.
     */
    private function countingSender(): SendingFile
    {
        return new class(self::CALLER) implements SendingFile
        {
            public int $asked = 0;

            public function __construct(private readonly string $file) {}

            #[Override]
            public function current(): Option
            {
                $this->asked++;

                return new Some($this->file);
            }
        };
    }

    /**
     * A table of more rows than the check leaves alone, with no index on its names, made outside the transaction of the
     * test so another connection sees it.
     */
    private function largeTable(): PDO
    {
        $settings = [...DB::connection()->getConfig(), 'database' => DB::connection()->getDatabaseName()];
        $pdo = new PostgresConnector()->connect($settings);
        $rows = RunningPlanCheck::LEAST_ROWS * 2;

        $pdo->exec('drop table if exists '.self::TABLE);
        $pdo->exec('create table '.self::TABLE.' (id integer primary key, name text not null)');
        $pdo->exec('insert into '.self::TABLE." select n, 'name ' || n from generate_series(1, {$rows}) n");
        $pdo->exec('analyze '.self::TABLE);

        return $pdo;
    }
}
