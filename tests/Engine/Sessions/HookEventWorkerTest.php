<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Bus\MessagesSent;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\HookEventWorker;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\Shell\Exceptions\HookProgramAway;
use App\Engine\States\Models\ActorFrame;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Hooks\AgentCrowd;
use Tests\Hooks\PlayedAgent;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(HookEventWorker::class)]
final class HookEventWorkerTest extends EngineTestCase
{
    public function test_it_handles_the_hooks_of_one_actor_after_the_other_until_none_waits(): void
    {
        [$first, $second] = $this->openRuns();

        $this->addHooks($first, 3);
        $this->addHooks($second, 2);

        $worker = $this->app->make(HookEventWorker::class);

        $this->assertSame([3, 2, 0], [$worker->handleNext(), $worker->handleNext(), $worker->handleNext()]);
        $this->assertSame(3, $this->recordedOf($first));
        $this->assertSame(2, $this->recordedOf($second));
    }

    public function test_a_job_that_is_queued_while_a_hook_is_handled_acts_as_the_agent_of_that_hook(): void
    {
        [$first, $second] = $this->openRuns();

        $this->addHooks($first, 1);
        $this->addHooks($second, 1);

        // An earlier job left its context in the facade the queue reads.
        Context::add('earlier', true);

        $actorIds = [];

        Event::listen(MessagesSent::class, self::queueJob(...));
        Event::listen(JobProcessing::class, static function (JobProcessing $event) use (&$actorIds): void {
            $context = $event->job->payload()['illuminate:log:context'] ?? [];

            $actorIds[] = unserialize($context['hidden']['acting_actor_id'] ?? 'N;');
        });

        $worker = $this->app->make(HookEventWorker::class);

        $worker->handleNext();
        $worker->handleNext();

        $this->assertSame([$first->actor_id, $second->actor_id], array_values(array_unique($actorIds)));
    }

    public function test_an_actor_another_worker_has_is_passed_over(): void
    {
        [$first, $second] = $this->openRuns();

        $this->addHooks($first, 3);
        $this->addHooks($second, 2);

        $other = DB::connectUsing('other', DB::connection()->getConfig());
        $lock = ["hook-events:{$first->actor_id}"];

        $other->select('select pg_advisory_lock(hashtextextended(?, 0))', $lock);

        $worker = $this->app->make(HookEventWorker::class);

        $this->assertSame([2, 0], [$worker->handleNext(), $worker->handleNext()]);

        $other->select('select pg_advisory_unlock(hashtextextended(?, 0))', $lock);
        $other->disconnect();

        $this->assertSame(3, $worker->handleNext());
    }

    #[WritesRecords('a hook that failed many times before')]
    public function test_a_hook_that_keeps_failing_is_set_aside_and_the_ones_after_it_go_on(): void
    {
        Exceptions::fake();

        [$run] = $this->openRuns();

        $this->addHooks($run, 3);

        DB::table('hook_events')->where('id', DB::table('hook_events')->min('id'))->update(['payload' => 'broken']);

        $worker = $this->app->make(HookEventWorker::class);
        $handled = array_map(static fn (): int => $worker->handleNext(), range(1, 5));

        $this->assertSame([1, 1, 1, 2, 0], $handled);
        $this->assertSame(2, $this->recordedOf($run));
        $this->assertDatabaseCount('hook_events', 1);

        Exceptions::assertReportedCount(3);
    }

    public function test_hooks_wait_for_the_program_that_reads_commands_and_none_counts_as_failed(): void
    {
        Exceptions::fake();
        Sleep::fake();

        [$run] = $this->openRuns();

        $this->openSession($run);
        $this->addHooks($run, 3);

        $address = config('journal.hooks.address');
        $worker = $this->app->make(HookEventWorker::class);

        config(['journal.hooks.address' => 'http://127.0.0.1:1']);

        $handled = array_map(static fn (): int => $worker->handleNext(), range(1, 4));

        $this->assertSame([0, 0, 0, 0], $handled);
        $this->assertSame([0, 0, 0], DB::table('hook_events')->pluck('attempts')->all());

        Exceptions::assertReported(HookProgramAway::class);

        config(['journal.hooks.address' => $address]);

        $this->assertSame(3, $worker->handleNext());
        $this->assertDatabaseEmpty('hook_events');
    }

    public function test_a_failure_halfway_leaves_every_hook_waiting(): void
    {
        Exceptions::fake();

        [$run] = $this->openRuns();

        $this->addHooks($run, 3);

        $isCutOff = true;

        ActorFrame::saving(static function () use (&$isCutOff): void {
            if ($isCutOff) {
                $isCutOff = false;

                throw new RuntimeException('The worker fell over.');
            }
        });

        $worker = $this->app->make(HookEventWorker::class);

        $worker->handleNext();

        $this->assertDatabaseCount('hook_events', 3);
        $this->assertSame(0, $this->recordedOf($run));

        $this->assertSame([1, 2], [$worker->handleNext(), $worker->handleNext()]);
        $this->assertSame(3, $this->recordedOf($run));
    }

    public function test_a_worker_that_dies_while_it_records_leaves_the_hooks_to_the_next(): void
    {
        Exceptions::fake();

        [$run] = $this->openRuns();

        $this->addHooks($run, 3);

        $isCutOff = true;

        DriverRunHookCall::creating(static function () use (&$isCutOff): void {
            if ($isCutOff) {
                $isCutOff = false;

                throw new RuntimeException('The worker fell over.');
            }
        });

        $worker = $this->app->make(HookEventWorker::class);

        $worker->handleNext();

        $this->assertDatabaseCount('hook_events', 3);
        $this->assertSame(0, $this->recordedOf($run));

        $this->assertSame([1, 2, 0], [$worker->handleNext(), $worker->handleNext(), $worker->handleNext()]);
        $this->assertDatabaseEmpty('hook_events');
        $this->assertSame(3, $this->recordedOf($run));
    }

    private static function queueJob(): void
    {
        dispatch(static fn (): bool => true);
    }

    /**
     * The runs of two agents of one user.
     *
     * @return list<DriverRun>
     */
    private function openRuns(): array
    {
        $this->app->make(AgentCrowd::class)->gather(2, seed: 1);

        return DriverRun::query()->orderBy('id')->get()->all();
    }

    /**
     * Starts the session of the agent, which gives it the states that look at its commands.
     */
    private function openSession(DriverRun $run): void
    {
        $start = new PlayedAgent($run->id, 7)->opening()[0];
        $call = $run->hooks()->callOf($start, $run->working_folder);

        $this->dispatch(new ReceiveHookCallCommand($run->id, $call));
    }

    /**
     * Adds so many hooks of an agent at work to those that wait.
     */
    private function addHooks(DriverRun $run, int $count): void
    {
        $agent = new PlayedAgent($run->id, 7);

        for ($number = 1; $number <= $count; $number++) {
            $event = new HookEvent((string) Str::ulid(), $run->id, $agent->nextHook(), HookResponse::neutral());

            $this->seedHookEvent($run->actor_id, $event);
        }
    }

    /**
     * How many hooks of the run were recorded.
     */
    private function recordedOf(DriverRun $run): int
    {
        return $run->allHookCalls()->count();
    }
}
