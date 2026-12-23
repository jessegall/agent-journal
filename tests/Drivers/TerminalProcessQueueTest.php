<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\Data\TerminalProcessStartData;
use App\Drivers\Data\TerminalProcessWorkData;
use App\Drivers\TerminalProcessQueue;
use Illuminate\Contracts\Cache\Repository;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TerminalProcessQueue::class)]
final class TerminalProcessQueueTest extends EngineTestCase
{
    /**
     * The actor.
     */
    private const string ACTOR = 'actor-1';

    public function test_a_start_whose_answer_was_lost_goes_again_until_the_terminal_has_it(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $queue->addStart(self::ACTOR, new TerminalProcessStartData('process-1', 'echo hi', 'key-1'));

        $this->assertSame(['process-1'], $this->startsIn($queue->take(self::ACTOR, [], [])));
        $this->assertSame([], $this->startsIn($queue->take(self::ACTOR, [], [])));

        $this->travel(21)->seconds();

        $this->assertSame(['process-1'], $this->startsIn($queue->take(self::ACTOR, [], [])));
        $this->assertSame(['process-1'], $queue->waitingStartsOf(self::ACTOR));

        $this->travel(21)->seconds();

        $this->assertTrue($queue->take(self::ACTOR, ['process-1'], [])->isEmpty());
        $this->assertSame([], $queue->waitingStartsOf(self::ACTOR));
        $this->assertFalse($queue->hasWork(self::ACTOR));
    }

    public function test_a_start_the_terminal_reported_is_not_sent_again(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $queue->addStart(self::ACTOR, new TerminalProcessStartData('process-1', 'echo hi', 'key-1'));
        $queue->take(self::ACTOR, [], []);

        $this->travel(21)->seconds();

        $this->assertTrue($queue->take(self::ACTOR, [], ['process-1'])->isEmpty());
        $this->assertFalse($queue->hasWork(self::ACTOR));
    }

    public function test_a_start_that_never_arrives_is_given_up_after_three_sends(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $queue->addStart(self::ACTOR, new TerminalProcessStartData('process-1', 'echo hi', 'key-1'));

        foreach (range(1, 3) as $send) {
            $this->assertSame(['process-1'], $this->startsIn($queue->take(self::ACTOR, [], [])), "send {$send}");
            $this->travel(21)->seconds();
        }

        $this->assertTrue($queue->take(self::ACTOR, [], [])->isEmpty());
        $this->assertSame([], $queue->waitingStartsOf(self::ACTOR));
    }

    public function test_a_stop_goes_again_while_its_process_still_lives_at_the_terminal(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);
        $queue->addStop(self::ACTOR, 'process-1');

        $this->assertSame(['process-1'], $queue->take(self::ACTOR, ['process-1'], [])->stops);

        $this->travel(21)->seconds();

        $this->assertSame(['process-1'], $queue->take(self::ACTOR, ['process-1'], [])->stops);
        $this->assertTrue($queue->take(self::ACTOR, [], [])->isEmpty());
        $this->assertFalse($queue->hasWork(self::ACTOR));
    }

    public function test_the_parts_of_a_shell_line_to_end_go_once(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);

        $queue->addSegmentStops(self::ACTOR, ['segment-1', 'segment-2']);

        $this->assertSame(['segment-1', 'segment-2'], $queue->take(self::ACTOR, [], [])->segments);
        $this->assertTrue($queue->take(self::ACTOR, [], [])->isEmpty());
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

    public function test_the_output_comes_without_the_codes_of_its_colours(): void
    {
        $queue = $this->app->make(TerminalProcessQueue::class);

        $queue->keepOutput('process-1', "\e[37;41mERRORS!\e[0m\n\e[32mdone\e[0m");

        $this->assertSame("ERRORS!\ndone", $queue->outputOf('process-1')->get());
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
