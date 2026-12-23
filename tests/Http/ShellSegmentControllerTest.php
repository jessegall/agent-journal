<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Http\Controllers\Hooks\ShellSegmentController;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Tests\Support\FindsShellSegments;

#[Tests(ShellSegmentController::class)]
final class ShellSegmentControllerTest extends EngineTestCase
{
    use FindsShellSegments;

    /**
     * The segment id.
     */
    private const string SEGMENT_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    /**
     * The second segment id.
     */
    private const string SECOND_SEGMENT_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC2';

    /**
     * The call id.
     */
    private const string CALL_ID = '01M9MCQ7XKAE84GJKJ86Z3DTD1';

    /**
     * The second call id.
     */
    private const string SECOND_CALL_ID = '01M9MCQ7XKAE84GJKJ86Z3DTD2';

    /**
     * The token.
     */
    private const string TOKEN = 'segment-token';

    public function test_a_segment_started_and_stopped_is_recorded_with_its_exit_code(): void
    {
        $this->recordEvents();

        $actorId = $this->runWithSegment(self::SEGMENT_ID);

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertSame(self::SEGMENT_ID, $this->runningSegmentOf($actorId, 'npm test')->get()->id);

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 3,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertTrue($this->runningSegmentOf($actorId, 'npm test')->isEmpty());
        $this->assertRaised(ShellSegmentStarted::class);
        $this->assertRaised(ShellSegmentStopped::class, static fn (ShellSegmentStopped $event): bool => $event->exitCode === 3);
    }

    public function test_a_background_command_reports_its_stop_after_its_run_ended(): void
    {
        $actorId = $this->runWithSegment(self::SEGMENT_ID);

        $segments = $this->app->make(ShellSegmentCache::class);
        $run = DriverRun::query()->issuedToken(self::TOKEN)->firstOrFail();

        $segments->start(self::SEGMENT_ID, microtime(true));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 0,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertTrue($this->runningSegmentOf($actorId, 'npm test')->isEmpty());
    }

    public function test_a_report_without_the_run_token_is_refused(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_a_report_for_another_actors_segment_is_refused(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $other = $this->newActor();

        $this->dispatch(new CreateDriverRunCommand($other->actorId(), 'other', DriverRun::hashOf('other-token'), StreamJsonDriver::class, workingFolder: None::create()));

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer other-token'])->assertUnauthorized();
    }

    public function test_the_run_reports_for_the_command_of_a_subagent_its_driver_started(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $host = DriverRun::query()->issuedToken(self::TOKEN)->sole();
        $childId = $this->newActor()->actorId();

        $this->dispatch(new OpenObservedRunCommand($childId, $host->id, 'chat', 'child-key'));
        $this->keepSegmentOfSubagent($childId);

        $this->postJson('/shell-segments/'.self::SECOND_SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertSame(self::SECOND_SEGMENT_ID, $this->runningSegmentOf($childId, 'npm test')->get()->id);

        $this->dispatch(new EndDriverRunCommand($host->id));

        $this->postJson('/shell-segments/'.self::SECOND_SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 0,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertTrue($this->runningSegmentOf($childId, 'npm test')->isEmpty());
    }

    public function test_the_run_of_another_agent_reports_nothing_for_a_subagent(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $other = new CreateDriverRunCommand($this->newActor()->actorId(), 'other', DriverRun::hashOf('other-token'), StreamJsonDriver::class);
        $childId = $this->newActor()->actorId();

        $this->dispatch(new OpenObservedRunCommand($childId, $this->dispatch($other)->id, 'chat', 'child-key'));
        $this->keepSegmentOfSubagent($childId);

        $this->postJson('/shell-segments/'.self::SECOND_SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertUnauthorized();
    }

    public function test_a_report_for_a_segment_never_kept_is_refused(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $this->postJson('/shell-segments/unknown', ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertUnauthorized();
    }

    public function test_a_background_process_reports_only_with_the_token_made_for_it(): void
    {
        $actorId = $this->actor()->actorId();

        $this->app->make(ShellSegmentCache::class)->registerProcess($actorId, 'process_1', 'npm', 'process-token');

        $this->postJson('/shell-segments/process_1', ['signal' => 'started'], ['Authorization' => 'Bearer process-token'])->assertNoContent();
        $this->postJson('/shell-segments/process_1', ['signal' => 'started'], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->postJson('/shell-segments/process_1', ['signal' => 'started'])->assertUnauthorized();
    }

    public function test_a_report_changes_only_the_segment_of_its_call(): void
    {
        $actorId = $this->runWithSegment(self::SEGMENT_ID);

        $other = WrappedSegmentData::from([
            'id' => self::SECOND_SEGMENT_ID,
            'text' => 'npm test',
        ]);

        $segments = $this->app->make(ShellSegmentCache::class);

        $this->dispatch(new RecordShellSegmentsCommand($actorId, self::SECOND_CALL_ID, 'npm test', 'npm test', [
            $other,
        ]));

        $segments->start(self::SEGMENT_ID, microtime(true));
        $segments->start(self::SECOND_SEGMENT_ID, microtime(true));

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 0,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $stillRunning = $this->runningSegmentOf($actorId, 'npm test')->get();

        $this->assertSame([self::SECOND_SEGMENT_ID, self::SECOND_CALL_ID], [$stillRunning->id, $stillRunning->callId]);
    }

    /**
     * Keeps the second segment as one of a command the subagent runs.
     */
    private function keepSegmentOfSubagent(string $actorId): void
    {
        $segment = WrappedSegmentData::from(['id' => self::SECOND_SEGMENT_ID, 'text' => 'npm test']);

        $this->dispatch(new RecordShellSegmentsCommand(
            $actorId,
            self::SECOND_CALL_ID,
            'npm test',
            'npm test',
            [$segment],
            isOfSubagent: true,
        ));
    }

    /**
     * A run of a new acting actor with one kept segment of a shell tool call; gives the actor's id.
     */
    private function runWithSegment(string $segmentId): string
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', DriverRun::hashOf(self::TOKEN), StreamJsonDriver::class, workingFolder: None::create()));

        $this->dispatch(new RecordShellSegmentsCommand($actorId, self::CALL_ID, 'npm test', 'npm test', [WrappedSegmentData::from([
            'id' => $segmentId,
            'text' => 'npm test',
        ])]));

        return $actorId;
    }
}
