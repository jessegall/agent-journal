<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\RequestLog\Queries\QueryRecorder;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\DB;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(QueryRecorder::class)]
final class QueryRecorderTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    protected function setUp(): void
    {
        parent::setUp();

        config(['logging.channels.queries' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
    }

    public function test_a_request_writes_its_queries_with_their_position_once_a_user_switched_it_on(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(QueryRecorder::SWITCH, true));

        $this->get(route('setup.accounts'))->assertOk();

        $record = $this->writtenFor('setup.accounts');

        $this->assertSame('request', $record->context['type']);
        $this->assertGreaterThan(0, $record->context['queries']);
        $this->assertMatchesRegularExpression('~^(app|domain)/.+\.php:\d+$~', $record->context['slowest'][0]['positions'][0]);
    }

    public function test_nothing_is_written_while_the_switch_is_off(): void
    {
        $this->actor();

        $this->get(route('setup.accounts'))->assertOk();

        $this->assertSame([], $this->written());
    }

    public function test_the_switch_is_looked_up_once_for_what_a_worker_does_within_a_few_seconds(): void
    {
        $this->actor();
        $this->freezeTime();

        $recorder = $this->app->make(QueryRecorder::class);

        $workThrough = function (int $jobs) use ($recorder): void {
            foreach (range(1, $jobs) as $job) {
                // Each request and each job begins with settings nobody read yet.
                $this->app->forgetScopedInstances();

                $recorder->start();
                $recorder->finish("job {$job}");
            }
        };

        $this->assertCount(1, $this->queriesOn('setting_values', static fn () => $workThrough(10)));

        $this->travel(6)->seconds();

        $this->assertCount(1, $this->queriesOn('setting_values', static fn () => $workThrough(10)));
    }

    public function test_the_same_query_is_counted_and_its_values_are_left_out(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(QueryRecorder::SWITCH, true));

        $recorder = $this->app->make(QueryRecorder::class);

        $recorder->start();

        DB::select("select 'fake-secret' as word where 1 = ?", [1]);
        DB::select("select 'fake-other' as word where 1 = ?", [1]);

        $recorder->finish('two queries');

        $record = $this->writtenFor('two queries');
        $counts = array_column($record->context['slowest'], 'count', 'sql');

        $this->assertSame(2, $counts['select ? as word where 1 = ?']);
        $this->assertStringNotContainsString('fake-', (string) json_encode($record->context));
    }

    /**
     * What was written about this request or work; the jobs that run beside it write lines of their own.
     */
    private function writtenFor(string $message): LogRecord
    {
        $record = array_find($this->written(), static fn (LogRecord $found): bool => $found->message === $message);

        $this->assertInstanceOf(LogRecord::class, $record);

        return $record;
    }

    /**
     * What was written in the log of the queries.
     *
     * @return list<LogRecord>
     */
    private function written(): array
    {
        $channel = $this->app->make(LogManager::class)->channel('queries');

        $this->assertInstanceOf(Logger::class, $channel);

        $log = $channel->getLogger();

        $this->assertInstanceOf(\Monolog\Logger::class, $log);

        [$handler] = $log->getHandlers();

        $this->assertInstanceOf(TestHandler::class, $handler);

        return array_values($handler->getRecords());
    }
}
