<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\CommandRules\Commands\OpenCommandRequest\OpenCommandRequestCommand;
use App\CommandRules\Enums\RequestPauseReason;
use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessRun;
use App\Processes\Enums\PartResultType;
use App\Processes\OutputSummaries;
use App\Processes\Values\PartKey;
use App\Values\PartEnd;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissions;
use Tests\TestCase;

/**
 * A test, check or build that ran with no reader says so, so its agent adds one; a part no reader is meant for, such
 * as an echo, states no result at all.
 */
#[TestsMachinery(OutputSummaries::class)]
final class OutputSummariesTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ProcessOutputDisk::fake();
    }

    public function test_a_check_with_no_reader_asks_for_one_and_an_echo_states_nothing(): void
    {
        $this->journal->owner('Kim');
        $run = ProcessRun::create($this->journal->actorCalled('Kim'), TestRunAdmissions::of());
        // Admission opens the request of a check that no reader reads, as the run's actor.
        $this->journal->asOwner(new OpenCommandRequestCommand(
            'phpstan analyse',
            hash('sha256', 'phpstan analyse'),
            'vendor/bin/phpstan analyse',
            base_path(),
            RequestPauseReason::ReaderRequired,
        ));
        $this->endedPart($run, 1, 'phpstan analyse');
        $this->endedPart($run, 2, 'echo');

        $parts = $this->journal->asOwnerReading(fn () => $this->app->make(OutputSummaries::class)->of($run))->parts;

        $this->assertSame(
            [PartResultType::NoReader->value, PartResultType::Unread->value],
            [$parts[0]->partSummary['type'], $parts[1]->partSummary['type']],
        );
    }

    private function endedPart(ProcessRun $run, int $node, string $operation): void
    {
        $part = PartRun::create($run, new PartKey($node, 1, $operation));
        $part->start('host', 1);
        $part->finishProcess(PartEnd::exited(0));
    }
}
