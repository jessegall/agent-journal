<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Events\LineSegmentsStopped;
use App\Engine\Shell\Jobs\RecordEarlyLineReport;
use App\Engine\Shell\Lines\Data\WrappedSegmentData;
use App\Http\Controllers\Hooks\ShellLineReportController;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShellLineReportController::class)]
final class ShellLineReportControllerTest extends EngineTestCase
{
    /**
     * A segment of the acting agent.
     */
    private const string SEGMENT_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC1';

    /**
     * A segment of another agent.
     */
    private const string OUTSIDE_SEGMENT_ID = '01M9MCQ7XKAE84GJKJ86Z3DTC2';

    public function test_the_report_of_a_line_records_what_its_segments_did(): void
    {
        $this->runWithSegment($this->actor(), self::SEGMENT_ID, 'line-token');
        $this->recordEvents();

        $this->report('line-token', self::SEGMENT_ID)->assertNoContent();

        $this->assertRaised(
            LineSegmentsStopped::class,
            static fn (LineSegmentsStopped $event): bool => in_array(3, $event->exitCodes, true),
        );
    }

    public function test_a_report_with_a_wrong_token_or_with_a_segment_of_another_agent_records_nothing(): void
    {
        $this->runWithSegment($this->actor(), self::SEGMENT_ID, 'line-token');
        $this->runWithSegment($this->newActor(), self::OUTSIDE_SEGMENT_ID, 'other-token');
        $this->recordEvents();

        $this->report('wrong', self::SEGMENT_ID)->assertUnauthorized();
        $this->report('line-token', self::SEGMENT_ID, self::OUTSIDE_SEGMENT_ID)->assertUnauthorized();

        $this->assertNotRaised(LineSegmentsStopped::class);
    }

    public function test_a_report_that_comes_before_the_hook_of_its_tool_is_recorded_once_the_line_is_known(): void
    {
        Queue::fake([RecordEarlyLineReport::class]);

        $actor = $this->actor();

        $this->runWithSegment($actor, self::SEGMENT_ID, 'line-token');
        $this->recordEvents();

        $this->report('line-token', self::OUTSIDE_SEGMENT_ID)->assertNoContent();
        $this->report('wrong', self::OUTSIDE_SEGMENT_ID)->assertUnauthorized();

        $this->assertNotRaised(LineSegmentsStopped::class);

        $this->runWithSegment($actor, self::OUTSIDE_SEGMENT_ID, 'next-token');
        $this->app->call([Queue::pushed(RecordEarlyLineReport::class)->sole(), 'handle']);

        $this->assertRaised(
            LineSegmentsStopped::class,
            static fn (LineSegmentsStopped $event): bool => isset($event->exitCodes[self::OUTSIDE_SEGMENT_ID]),
        );
    }

    public function test_the_report_of_a_run_records_the_line_of_a_child_its_driver_started(): void
    {
        $child = $this->newActor();

        $this->runWithSegment($this->actor(), self::SEGMENT_ID, 'line-token');
        $this->runWithSegment($child, self::OUTSIDE_SEGMENT_ID, 'own-token');

        $host = DriverRun::query()->issuedToken('line-token')->sole();

        $this->dispatch(new OpenObservedRunCommand($child->actorId(), $host->id, 'chat', 'child-key'));
        $this->recordEvents();

        $this->report('line-token', self::SEGMENT_ID, self::OUTSIDE_SEGMENT_ID)->assertNoContent();

        $this->assertRaised(
            LineSegmentsStopped::class,
            static fn (LineSegmentsStopped $event): bool => isset($event->exitCodes[self::OUTSIDE_SEGMENT_ID]),
        );
    }

    /**
     * Sends a report as the script beside a line does, in which each segment stopped with code 3.
     *
     * @return TestResponse<Response>
     */
    private function report(string $token, string ...$segmentIds): TestResponse
    {
        $runs = array_map(static fn (string $segmentId): array => [
            'segment' => $segmentId,
            'startedAt' => 1798035452.141001,
            'stoppedAt' => 1798035452.141002,
            'exitCode' => 3,
        ], $segmentIds);

        return $this->postJson('/shell-segments/line', ['runs' => $runs], ['Authorization' => "Bearer {$token}"]);
    }

    /**
     * A run of the actor with one kept segment of a shell tool call.
     */
    private function runWithSegment(Actor $actor, string $segmentId, string $token): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            "chat of {$token}",
            DriverRun::hashOf($token),
            StreamJsonDriver::class,
            workingFolder: None::create(),
        ));

        $this->dispatch(new RecordShellSegmentsCommand($actor->actorId(), "call of {$token}", [
            WrappedSegmentData::from(['id' => $segmentId, 'text' => 'make']),
        ]));
    }
}
