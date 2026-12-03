<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Processes\Dtos\PartEnd;
use App\Processes\Dtos\PartKey;
use App\Processes\Dtos\PartSummary;
use App\Processes\Enums\PartResultType;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputSummaries;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Enums\RequestPauseReason;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissions;
use Tests\TestCase;

/**
 * A test, check or build that ran with no reader says so, so its agent adds one; a part no reader is meant for, such
 * as an echo, states no result at all; and a part whose reader has not given its result yet is still being read.
 */
#[TestsMachinery(OutputSummaries::class)]
final class OutputSummariesTest extends TestCase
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
        $run = ProcessRun::create($this->journal->actorCalled('Kim'), TestRunAdmissions::of());
        // Admission opens the request of a check that no reader reads, as the run's actor.
        $this->journal->asOwner(new OpenShellRequestCommand(
            'phpstan analyse',
            hash('sha256', 'phpstan analyse'),
            'vendor/bin/phpstan analyse',
            base_path(),
            RequestPauseReason::ReaderRequired,
        ));
        $this->endedPart($run, 1, 'phpstan analyse');
        $this->endedPart($run, 2, 'echo');

        $parts = $this->journal->asOwnerReading(fn () => $this->partsOf($run));

        $this->assertSame(
            [PartResultType::NoReader->value, PartResultType::Unread->value],
            [$parts[0]->partSummary['type'], $parts[1]->partSummary['type']],
        );
    }

    public function test_a_part_whose_reader_has_not_given_its_result_yet_is_still_being_read(): void
    {
        $part = $this->normalRun(0, self::PASSED_OUTPUT);
        $run = ProcessRun::findForAnyActor($part->process_run_id);
        $this->journal->actAsAgentIds($this->start->agent->id, $this->start->session->id);

        $parts = $this->partsOf($run);

        $this->assertSame(PartResultType::Reading->value, $parts[0]->partSummary['type']);
    }

    /**
     * @return list<PartSummary>
     */
    private function partsOf(ProcessRun $run): array
    {
        $summaries = $this->app->make(OutputSummaries::class);
        $parts = $run->parts()->bySyntaxNodeThenAttempt()->get();

        return array_values($parts->map(fn (PartRun $part) => $summaries->partOf($run, $part))->all());
    }

    private function endedPart(ProcessRun $run, int $node, string $operation): void
    {
        $part = PartRun::create($run, new PartKey($node, 1, $operation));
        $part->start('host', 1);
        $part->finishProcess(PartEnd::exited(0));
    }
}
