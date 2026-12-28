<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Options\Some;
use Domain\Projects\Data\FolderWorkData;
use Domain\Projects\Enums\FolderWorkStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Support\FolderWorkQueue;
use Illuminate\Support\Sleep;
use Override;
use Tests\Support\ArraySharedValues;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderWorkQueue::class)]
final class FolderWorkQueueTest extends EngineTestCase
{
    /**
     * The hash of the key the machine asks with.
     */
    private const string KEY = 'key-of-a-machine';

    /**
     * The agent whose commands these are.
     */
    private const string ACTOR = '01JACTORAAAAAAAAAAAAAAAAAA';

    private FolderWorkQueue $queue;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->queue = $this->app->make(FolderWorkQueue::class);
    }

    public function test_nothing_waits_for_a_machine_that_is_offline(): void
    {
        $this->expectExceptionObject(ProjectRefused::machineOffline());

        $this->queue->add(self::KEY, self::ACTOR, 'ls');
    }

    public function test_commands_are_given_out_once_in_their_order_to_their_own_machine(): void
    {
        $this->queue->take(self::KEY);

        $first = $this->queue->add(self::KEY, self::ACTOR, 'first', new Some('input'));
        $second = $this->queue->add(self::KEY, self::ACTOR, 'second');

        $this->assertTrue($this->queue->take('another-machine')->isEmpty());

        $taken = $this->queue->take(self::KEY)->get();

        $this->queue->end(self::KEY, $first, 0);

        $this->assertSame([$first, 'first', 'input'], [
            $taken->id,
            $taken->command,
            base64_decode($taken->input->get()),
        ]);

        $this->assertSame($second, $this->queue->take(self::KEY)->get()->id);
        $this->assertTrue($this->queue->take(self::KEY)->isEmpty());
    }

    public function test_a_machine_that_only_asks_writes_nothing(): void
    {
        $this->queue->take(self::KEY);

        $this->queue->end(self::KEY, $this->queue->add(self::KEY, self::ACTOR, 'ls'), 0);

        $this->queue->take(self::KEY);

        $values = $this->app->make(ArraySharedValues::class);
        $before = $values->requests;

        $this->assertTrue($this->queue->take(self::KEY)->isEmpty());
        $this->assertSame($before + 1, $values->requests);
    }

    public function test_a_command_is_followed_until_it_is_over(): void
    {
        $looks = 0;
        $work = $this->runningWork();

        Sleep::fake();

        Sleep::whenFakingSleep(function () use (&$looks, $work): void {
            if (++$looks === 3) {
                $this->queue->end(self::KEY, $work, 0);
            }
        });

        $this->assertTrue($this->queue->follow(self::KEY, $work, 20)->get()->isOver());

        Sleep::assertSleptTimes(3);
    }

    public function test_a_command_that_takes_too_long_is_followed_no_longer_than_the_seconds_given(): void
    {
        $work = $this->runningWork();

        Sleep::fake();

        $this->assertFalse($this->queue->follow(self::KEY, $work, 20)->get()->isOver());

        Sleep::assertSleptTimes(80);
    }

    public function test_the_output_and_the_end_are_kept(): void
    {
        $work = $this->runningWork();

        $this->assertTrue($this->queue->keepOutput(self::KEY, $work, 'printed'));

        $this->queue->end(self::KEY, $work, 3);

        $this->assertSame('printed', $this->queue->outputOf($work)->get());
        $this->assertSame(FolderWorkStatus::Ended, $this->workOf($work)->status);
        $this->assertSame(3, $this->workOf($work)->exitCode->get());
    }

    public function test_a_stopped_command_may_not_go_on_and_one_that_waited_never_runs(): void
    {
        $running = $this->runningWork();
        $waiting = $this->queue->add(self::KEY, self::ACTOR, 'later');

        $this->queue->stop(self::KEY, $running);
        $this->queue->stop(self::KEY, $waiting);

        $this->assertFalse($this->queue->keepOutput(self::KEY, $running, ''));

        $this->queue->end(self::KEY, $running, 137);

        $this->assertSame(FolderWorkStatus::NotRun, $this->workOf($waiting)->status);
        $this->assertTrue($this->queue->take(self::KEY)->isEmpty());
    }

    public function test_a_silent_machine_leaves_an_unknown_end_and_runs_nothing_later(): void
    {
        $running = $this->runningWork();
        $waiting = $this->queue->add(self::KEY, self::ACTOR, 'later');

        $this->travel(16)->seconds();

        $this->assertFalse($this->queue->isOnline(self::KEY));
        $this->assertSame(FolderWorkStatus::Unknown, $this->workOf($running)->status);
        $this->assertSame(FolderWorkStatus::NotRun, $this->workOf($waiting)->status);

        $this->assertFalse($this->queue->keepOutput(self::KEY, $running, 'back'));
        $this->assertTrue($this->queue->take(self::KEY)->isEmpty());
        $this->assertSame(FolderWorkStatus::NotRun, $this->workOf($waiting)->status);
    }

    public function test_an_end_that_comes_late_says_what_happened(): void
    {
        $work = $this->runningWork();

        $this->travel(1)->minutes();

        $this->queue->end(self::KEY, $work, 0);

        $this->assertSame(FolderWorkStatus::Ended, $this->workOf($work)->status);
    }

    /**
     * A command the machine took.
     */
    private function runningWork(): string
    {
        $this->queue->take(self::KEY);

        $work = $this->queue->add(self::KEY, self::ACTOR, 'sleep 5');

        $this->queue->take(self::KEY);

        return $work;
    }

    /**
     * The command as it is now.
     */
    private function workOf(string $id): FolderWorkData
    {
        return $this->queue->find(self::KEY, $id)->get();
    }
}
