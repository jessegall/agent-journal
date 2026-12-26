<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\TerminalProcessQueue;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TerminalProcessQueue::class)]
final class TerminalProcessQueueTest extends EngineTestCase
{
    public function test_a_start_whose_answer_was_lost_goes_again_until_the_terminal_has_it(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();
        $queue->addStart($runId, new TerminalProcessStartData('process-1', 'echo hi', 'key-1'));

        $this->assertSame(['process-1'], $this->startsIn($queue->take($runId, [], [])));
        $this->assertSame([], $this->startsIn($queue->take($runId, [], [])));

        $this->travel(21)->seconds();

        $this->assertSame(['process-1'], $this->startsIn($queue->take($runId, [], [])));
        $this->assertSame(['process-1'], $queue->waitingStartsOf($runId));

        $this->travel(21)->seconds();

        $this->assertTrue($queue->take($runId, ['process-1'], [])->isEmpty());
        $this->assertSame([], $queue->waitingStartsOf($runId));
        $this->assertFalse($queue->hasWork($runId));
    }

    public function test_a_start_the_terminal_reported_is_not_sent_again(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();
        $queue->addStart($runId, new TerminalProcessStartData('process-1', 'echo hi', 'key-1'));
        $queue->take($runId, [], []);

        $this->travel(21)->seconds();

        $this->assertTrue($queue->take($runId, [], ['process-1'])->isEmpty());
        $this->assertFalse($queue->hasWork($runId));
    }

    public function test_a_start_that_never_arrives_is_given_up_after_three_sends(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();
        $queue->addStart($runId, new TerminalProcessStartData('process-1', 'echo hi', 'key-1'));

        foreach (range(1, 3) as $send) {
            $this->assertSame(['process-1'], $this->startsIn($queue->take($runId, [], [])), "send {$send}");
            $this->travel(21)->seconds();
        }

        $this->assertTrue($queue->take($runId, [], [])->isEmpty());
        $this->assertSame([], $queue->waitingStartsOf($runId));
    }

    public function test_a_stop_goes_again_while_its_process_still_lives_at_the_terminal(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();
        $queue->addStop($runId, 'process-1');

        $this->assertSame(['process-1'], $queue->take($runId, ['process-1'], [])->stops);

        $this->travel(21)->seconds();

        $this->assertSame(['process-1'], $queue->take($runId, ['process-1'], [])->stops);
        $this->assertTrue($queue->take($runId, [], [])->isEmpty());
        $this->assertFalse($queue->hasWork($runId));
    }

    public function test_the_parts_of_a_shell_line_to_end_go_once(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();

        $queue->addSegmentStops($runId, ['segment-1', 'segment-2']);

        $this->assertSame(['segment-1', 'segment-2'], $queue->take($runId, [], [])->segments);
        $this->assertTrue($queue->take($runId, [], [])->isEmpty());
    }

    public function test_waiting_work_outlives_the_cache_and_goes_only_to_the_waiter_of_its_run(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();
        $start = new TerminalProcessStartData('process-1', 'echo hi', 'key-1');
        $queue->addStart($runId, $start);
        $queue->addStart($runId, $start);

        $this->app->make(CacheManager::class)->clear();

        $this->assertStringNotContainsString('key-1', DB::table('terminal_process_work')->sole()->payload);
        $this->assertTrue($queue->take('another-run', [], [])->isEmpty());

        $starts = $queue->take($runId, [], [])->starts;

        $this->assertCount(1, $starts);
        $this->assertSame($start->toArray(), $starts[0]->toArray());
    }

    public function test_a_stop_takes_away_a_start_that_was_never_sent_and_follows_one_that_was(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $runId = $this->terminalRun();
        $start = new TerminalProcessStartData('process-1', 'echo hi', 'key-1');
        $queue->addStart($runId, $start);

        $this->assertTrue($queue->addStop($runId, 'process-1'));
        $this->assertFalse($queue->hasWork($runId));

        $queue->addStart($runId, $start);
        $queue->take($runId, [], []);

        $this->assertFalse($queue->addStop($runId, 'process-1'));

        $work = $queue->take($runId, [], []);

        $this->assertSame([], $work->starts);
        $this->assertSame(['process-1'], $work->stops);
    }

    public function test_the_time_of_the_output_is_the_last_time_it_grew(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);

        $queue->keepOutput('process-1', '');
        $this->assertTrue($queue->lastPrintedAt('process-1')->isEmpty());

        $queue->keepOutput('process-1', 'one');

        $printedAt = now()->getTimestamp();

        $this->travel(5)->minutes();
        $queue->keepOutput('process-1', 'one');
        $this->assertSame($printedAt, $queue->lastPrintedAt('process-1')->get());

        $queue->keepOutput('process-1', 'one two');
        $this->assertSame(now()->getTimestamp(), $queue->lastPrintedAt('process-1')->get());
    }

    public function test_the_time_of_the_output_is_a_number_from_a_store_that_gives_it_back_as_text(): void
    {
        $cache = $this->app->make(Repository::class);
        $queue = $this->app->make(TerminalProcessQueue::class);

        $queue->keepOutput('process-1', 'one');

        $key = 'terminal-process-output:process-1:at';
        $this->assertTrue($cache->has($key));
        $cache->put($key, '1797997634', 60);

        $this->assertSame(1797997634, $queue->lastPrintedAt('process-1')->get());
    }

    public function test_output_that_ends_in_the_middle_of_a_character_is_kept_as_text_a_database_takes(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);

        $queue->keepOutput('process-1', "one\0 \xe2");

        $this->assertSame('one ?', $queue->outputOf('process-1')->get());
    }

    public function test_the_output_comes_without_the_codes_of_its_colours(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);

        $queue->keepOutput('process-1', "\e[37;41mERRORS!\e[0m\n\e[32mdone\e[0m");

        $this->assertSame("ERRORS!\ndone", $queue->outputOf('process-1')->get());
    }

    /**
     * The id of a new run in a terminal.
     */
    private function terminalRun(): string
    {
        return $this->dispatch(new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf(Str::random()),
            TerminalDriver::class,
            DriverRunType::Terminal,
        ))->id;
    }

    /**
     * The processes the work starts.
     *
     * @param  TerminalProcessWorkData  $work
     * @return list<string>
     */
    private function startsIn(TerminalProcessWorkData $work): array
    {
        return array_map(static fn (TerminalProcessStartData $start): string => $start->process, $work->starts);
    }
}
