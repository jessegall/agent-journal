<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Dtos\SegmentSummary;
use App\Processes\Enums\SegmentResultType;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputSummaryWriter;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Enums\RequestPauseReason;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissionFactory;
use Tests\TestCase;

/**
 * A test, check or build that ran with no reader says so, so its agent adds one; a segment no reader is meant for, such
 * as an echo, states no result at all; and a segment whose reader has not given its result yet is still being read.
 */
#[TestsMachinery(OutputSummaryWriter::class)]
final class OutputSummaryWriterTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    protected function setUp(): void
    {
        parent::setUp();

        ProcessOutputDisk::fake();
    }

    public function test_a_check_with_no_reader_requests_for_one_and_an_echo_states_nothing(): void
    {
        $this->journal->owner('Kim');
        $run = ProcessRun::create($this->journal->actorCalled('Kim'), TestRunAdmissionFactory::of());
        // Admission opens the request of a check that no reader reads, as the run's actor.
        $this->journal->asOwner(new OpenShellRequestCommand(
            operation: 'phpstan analyse',
            bindingDigest: hash('sha256', 'phpstan analyse'),
            line: 'vendor/bin/phpstan analyse',
            workingFolder: base_path(),
            reason: RequestPauseReason::ReaderRequired,
        ));
        $this->endedSegment($run, 1, 'phpstan analyse');
        $this->endedSegment($run, 2, 'echo');

        $segments = $this->journal->asOwnerReading(fn () => $this->segmentsOf($run));

        $this->assertSame(
            [SegmentResultType::NoReader, SegmentResultType::Unread],
            [$segments[0]->result->type, $segments[1]->result->type],
        );
    }

    public function test_a_segment_whose_reader_has_not_given_its_result_yet_is_still_being_read(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);
        $run = ProcessRunResolver::forAnyoneWithId($segment->process_run_id)->one()->resolve();
        $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id);

        $segments = $this->segmentsOf($run);

        $this->assertSame(SegmentResultType::Reading, $segments[0]->result->type);
    }

    /**
     * @return list<SegmentSummary>
     */
    private function segmentsOf(ProcessRun $run): array
    {
        $summaries = $this->app->make(OutputSummaryWriter::class);
        $segments = $run->segments()->bySyntaxNodeThenAttempt()->get();

        return array_values($segments->map(fn (SegmentRun $segment) => $summaries->segmentOf($run, $segment))->all());
    }

    private function endedSegment(ProcessRun $run, int $node, string $operation): void
    {
        $segment = SegmentRun::create($run, new SegmentKey($node, 1, $operation));
        $segment->start('host', 1);
        $segment->finishProcess(SegmentEnd::exited(0));
    }
}
