<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\RecordRunEvents\RecordRunEventsCommand;
use App\Deprecated\Processes\Commands\StopProcessRun\StopProcessRunCommand;
use App\Deprecated\Processes\Dtos\RunEventBatch;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\RunEventType;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\RunOutcome;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The runner sends a batch of a run's events; a heartbeat in it keeps the run alive.
 */
#[TestsCommand(RecordRunEventsCommand::class)]
final class RecordRunEventsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_heartbeat_keeps_the_run_alive(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');
        $run->forceFill(['heartbeat_at' => null])->save();

        $this->app->make(CommandBus::class)->run(new RecordRunEventsCommand(
            $run->id,
            RunEventBatch::from(['events' => [['sequence' => 1, 'type' => RunEventType::Heartbeat->value]]]),
        ));

        $this->assertNotNull($run->refresh()->heartbeat_at);
    }

    public function test_a_run_requested_to_stop_that_then_ends_ended_stopped_whatever_its_status(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'go build ./...')
            ->runningSegment('Build', new SegmentKey(1, 1, 'go'))
            ->processRunCalled('Build');
        $run->consumeFor('runner-key', (string) config('app.key'));
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new StopProcessRunCommand($run->id, 'not needed'));

        $batch = RunEventBatch::from(['events' => [['sequence' => 1, 'type' => RunEventType::RunFinished->value, 'code' => 2]]]);
        $bus->run(new RecordRunEventsCommand(
            $run->id,
            $batch,
        ));

        $this->assertSame(
            [LifecycleStatus::Stopped, RunLogicalResult::Stopped],
            [$run->refresh()->lifecycle, RunOutcome::query()->where('run_id', $run->id)->sole()->result],
        );
    }

    public function test_a_run_that_finishes_keeps_its_result_and_gives_its_readers_their_grace(): void
    {
        $this->freezeTime();
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'go build ./...')
            ->runningSegment('Build', new SegmentKey(1, 1, 'go'))
            ->processRunCalled('Build');
        $run->consumeFor('runner-key', (string) config('app.key'));

        $this->app->make(CommandBus::class)->run(new RecordRunEventsCommand(
            $run->id,
            RunEventBatch::from(['events' => [['sequence' => 1, 'type' => RunEventType::RunFinished->value, 'code' => 0]]]),
        ));

        $this->assertSame(
            [LifecycleStatus::Ended, RunLogicalResult::Succeeded],
            [$run->refresh()->lifecycle, RunOutcome::query()->where('run_id', $run->id)->sole()->result],
        );
        $this->assertSame(ProcessRun::READER_GRACE_SECONDS, $run->reader_seconds_left);
        $this->travel(ProcessRun::READER_GRACE_SECONDS + 1)->seconds();
        $this->assertSame(0, $run->reader_seconds_left);
    }
}
