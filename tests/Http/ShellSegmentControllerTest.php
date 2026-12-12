<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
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
    private const string TOKEN = 'segment-token';

    public function test_a_segment_started_and_stopped_is_recorded_with_its_exit_code(): void
    {
        Event::fake([ShellSegmentStarted::class, ShellSegmentStopped::class]);
        $this->runWithSegment('seg_1');

        $this->postJson('/shell-segments/seg_1', ['signal' => 'started'], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();
        $this->postJson('/shell-segments/seg_1', ['signal' => 'stopped', 'exitCode' => 3], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $segment = $this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_1')[0];
        $this->assertTrue($segment->startedAt->isDefined());
        $this->assertGreaterThanOrEqual($segment->startedAt->get(), $segment->stoppedAt->get());
        $this->assertSame(3, $segment->exitCode->get());
        Event::assertDispatched(ShellSegmentStarted::class);
        Event::assertDispatched(ShellSegmentStopped::class);
    }

    public function test_a_background_command_reports_its_stop_after_its_run_ended(): void
    {
        $this->runWithSegment('seg_9');
        $run = DriverRun::query()->issuedToken(self::TOKEN)->firstOrFail();
        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->postJson('/shell-segments/seg_9', ['signal' => 'stopped', 'exitCode' => 0], ['Authorization' => 'Bearer '.self::TOKEN])->assertNoContent();

        $this->assertTrue($this->app->make(ShellSegmentCache::class)->segmentsOf('toolu_1')[0]->stoppedAt->isDefined());
    }

    public function test_a_report_without_the_run_token_is_refused(): void
    {
        $this->runWithSegment('seg_2');

        $this->postJson('/shell-segments/seg_2', ['signal' => 'started'], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_a_report_for_another_actors_segment_is_refused(): void
    {
        $this->runWithSegment('seg_3');
        $other = $this->newActor();
        $this->dispatch(new CreateDriverRunCommand($other->getKey(), 'inbox:other', DriverRun::hashOf('other-token'), StreamJsonDriver::class, None::create()));

        $this->postJson('/shell-segments/seg_3', ['signal' => 'started'], ['Authorization' => 'Bearer other-token'])->assertUnauthorized();
    }

    public function test_a_report_for_a_segment_never_kept_is_refused(): void
    {
        $this->runWithSegment('seg_4');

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

    /**
     * A run of the acting actor with one kept segment of a shell tool call.
     */
    private function runWithSegment(string $segmentId): void
    {
        $actorId = $this->actor()->getKey();
        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf(self::TOKEN), StreamJsonDriver::class, None::create()));
        $this->dispatch(new CreateShellSegmentsCommand($actorId, 'toolu_1', 'npm test', 'npm test', [new WrappedSegmentData($segmentId, 'npm test')]));
    }
}
