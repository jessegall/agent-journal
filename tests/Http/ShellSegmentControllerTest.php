<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Events\ShellSegmentStopped;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Hooks\ShellSegmentController;
use Illuminate\Support\Facades\Event;
use PhpOption\None;

#[Tests(ShellSegmentController::class)]
final class ShellSegmentControllerTest extends EngineTestCase
{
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
        Event::fake([ShellSegmentStarted::class, ShellSegmentStopped::class]);

        $this->runWithSegment(self::SEGMENT_ID);

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 3,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $segment = $this->app->make(ShellSegmentCache::class)->segmentsOf(self::CALL_ID)[0];

        $this->assertTrue($segment->startedAt->isDefined());
        $this->assertGreaterThanOrEqual($segment->startedAt->get(), $segment->stoppedAt->get());
        $this->assertSame(3, $segment->exitCode->get());
        Event::assertDispatched(ShellSegmentStarted::class);
        Event::assertDispatched(ShellSegmentStopped::class);
    }

    public function test_a_background_command_reports_its_stop_after_its_run_ended(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $run = DriverRun::query()->issuedToken(self::TOKEN)->firstOrFail();

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 0,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertTrue($this->app->make(ShellSegmentCache::class)->segmentsOf(self::CALL_ID)[0]->stoppedAt->isDefined());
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

        $this->dispatch(new CreateDriverRunCommand($other->getKey(), 'inbox:other', DriverRun::hashOf('other-token'), StreamJsonDriver::class, None::create()));

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, ['signal' => 'started'], ['Authorization' => 'Bearer other-token'])->assertUnauthorized();
    }

    public function test_a_report_for_a_segment_never_kept_is_refused(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $this->postJson('/shell-segments/unknown', ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertUnauthorized();
    }

    public function test_a_background_process_reports_only_with_the_token_made_for_it(): void
    {
        $actorId = $this->actor()->getKey();

        $this->app->make(ShellSegmentCache::class)->registerProcess($actorId, 'process_1', 'npm', 'process-token');

        $this->postJson('/shell-segments/process_1', ['signal' => 'started'], ['Authorization' => 'Bearer process-token'])->assertNoContent();
        $this->postJson('/shell-segments/process_1', ['signal' => 'started'], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
        $this->postJson('/shell-segments/process_1', ['signal' => 'started'])->assertUnauthorized();
    }

    public function test_a_report_changes_only_the_segment_of_its_call(): void
    {
        $this->runWithSegment(self::SEGMENT_ID);

        $other = WrappedSegmentData::from(['id' => self::SECOND_SEGMENT_ID, 'text' => 'npm test']);

        $this->dispatch(new RecordShellSegmentsCommand($this->actor()->getKey(), self::SECOND_CALL_ID, 'npm test', 'npm test', [$other]));

        $this->postJson('/shell-segments/'.self::SEGMENT_ID, [
            'signal' => 'stopped',
            'exitCode' => 0,
        ], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $segments = $this->app->make(ShellSegmentCache::class);
        $reported = $segments->segmentsOf(self::CALL_ID)[0];

        $this->assertTrue($reported->stoppedAt->isDefined());
        $this->assertSame(self::CALL_ID, $reported->callId);
        $this->assertTrue($segments->segmentsOf(self::SECOND_CALL_ID)[0]->stoppedAt->isEmpty());
    }

    /**
     * A run of the acting actor with one kept segment of a shell tool call.
     */
    private function runWithSegment(string $segmentId): void
    {
        $actorId = $this->actor()->getKey();

        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf(self::TOKEN), StreamJsonDriver::class, None::create()));

        $this->dispatch(new RecordShellSegmentsCommand($actorId, self::CALL_ID, 'npm test', 'npm test', [WrappedSegmentData::from([
            'id' => $segmentId,
            'text' => 'npm test',
        ])]));
    }
}
