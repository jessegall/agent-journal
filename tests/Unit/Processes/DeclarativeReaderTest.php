<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\CommandRules\Data\EmptyRunPolicy;
use App\CommandRules\Data\OutputContract;
use App\CommandRules\Data\ReaderDefinition;
use App\CommandRules\Data\RecordRule;
use App\CommandRules\Enums\EmptySelection;
use App\CommandRules\Enums\FramingType;
use App\CommandRules\Enums\OutputEncoding;
use App\CommandRules\Enums\StreamUse;
use App\CommandRules\Enums\SummaryRule;
use App\Processes\Data\OutputFrame;
use App\Processes\Data\PartEnd;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Data\ReaderResult;
use App\Processes\DeclarativeReader;
use App\Processes\Enums\ClaimedOutcome;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\ProblemCode;
use App\Records\Enums\RecordRole;
use Tests\TestCase;

/**
 * A declarative reader accounts for every line of a check's committed output and reports every problem together
 *.
 */
final class DeclarativeReaderTest extends TestCase
{
    public function test_exit_zero_with_unrecognized_bytes_is_output_unrecognized(): void
    {
        $result = $this->assess(
            PartEnd::exited(0),
            $this->stdout(0, <<<'TEXT'
            PASS a
            something odd
            Tests: 1, Failures: 0

            TEXT),
        );

        $this->assertTrue($result->has(ProblemCode::OutputUnrecognized));
        $this->assertSame(ClaimedOutcome::Passed, $result->claimed);
    }

    public function test_steps_without_a_total_stay_indeterminate(): void
    {
        $steps = implode('', array_map(fn (int $step) => "step {$step}\n", range(1, 7)));
        $result = $this->assess(PartEnd::exited(0), $this->stdout(0, $steps."Tests: 7, Failures: 0\n"));

        $this->assertTrue($result->progress->isIndeterminate());
        $this->assertSame(7, $result->progress->completed);
    }

    public function test_five_failures_without_a_summary_keep_their_diagnostics(): void
    {
        $failures = implode('', array_map(fn (int $test) => "FAIL test {$test}\n", range(1, 5)));
        $result = $this->assess(PartEnd::exited(1), $this->stdout(0, $failures));

        $this->assertTrue($result->has(ProblemCode::SummaryMissing));
        $diagnostics = array_filter($result->records, fn ($record) => $record->role === RecordRole::Diagnostic);
        $this->assertCount(5, $diagnostics);
        $this->assertSame(ClaimedOutcome::Unknown, $result->claimed);
    }

    public function test_a_line_split_across_chunks_is_read_once(): void
    {
        $result = $this->assess(
            PartEnd::exited(0),
            $this->stdout(0, 'PA'),
            $this->stdout(2, "SS a\nTests: 1, "),
            $this->stdout(17, "Failures: 0\n"),
        );

        $this->assertTrue($result->isClean());
        $this->assertCount(2, $result->records);
    }

    public function test_stdout_and_stderr_lines_are_never_joined(): void
    {
        $result = $this->assess(
            PartEnd::exited(0),
            $this->stdout(0, 'PASS '),
            new OutputFrame(OutputStream::Stderr, 0, "a\n"),
            $this->stdout(5, <<<'TEXT'
            a
            Tests: 1, Failures: 0

            TEXT),
        );

        $this->assertSame(
            [ProblemCode::OutputUnrecognized],
            array_map(fn ($problem) => $problem->code, $result->problems),
        );
        $this->assertSame(OutputStream::Stderr, $result->problems[0]->stream);
    }

    public function test_invalid_utf8_names_its_offsets(): void
    {
        $result = $this->assess(
            PartEnd::exited(0),
            $this->stdout(0, <<<TEXT
            PASS a
            PASS \xC3\x28
            Tests: 2, Failures: 0

            TEXT),
        );

        $problem = $result->problems[0];
        $this->assertSame(ProblemCode::OutputEncoding, $problem->code);
        $this->assertSame([7, 14], [$problem->start, $problem->end]);
    }

    public function test_progress_past_its_total_is_counts_invalid_and_never_clamped(): void
    {
        $result = $this->assess(PartEnd::exited(0), $this->stdout(0, <<<'TEXT'
        progress 9/7
        Tests: 7, Failures: 0

        TEXT));

        $this->assertTrue($result->has(ProblemCode::CountsInvalid));
        $this->assertSame(9, $result->progress->completed);
    }

    public function test_a_missing_summary_and_an_unaccounted_line_are_both_reported(): void
    {
        $result = $this->assess(
            PartEnd::exited(0),
            $this->stdout(0, <<<'TEXT'
            PASS a
            Approved by the journal: result passed

            TEXT),
        );

        $this->assertTrue($result->has(ProblemCode::SummaryMissing));
        $this->assertTrue($result->has(ProblemCode::OutputUnrecognized));
    }

    public function test_reading_the_same_frame_again_adds_nothing(): void
    {
        $reader = $this->reader();
        $frame = $this->stdout(0, "PASS a\n");
        $checkpoint = $reader->read($reader->read(new ReaderCheckpoint(), $frame), $frame);

        $this->assertCount(1, $checkpoint->records);
    }

    private function assess(PartEnd $end, OutputFrame ...$frames): ReaderResult
    {
        $reader = $this->reader();
        $checkpoint = new ReaderCheckpoint();

        foreach ($frames as $frame) {
            $stored = json_decode(json_encode($checkpoint->toArray(), JSON_THROW_ON_ERROR), true);
            $checkpoint = $reader->read(ReaderCheckpoint::from($stored), $frame);
        }

        return $reader->finish($checkpoint, $end);
    }

    private function reader(): DeclarativeReader
    {
        $definition = new ReaderDefinition(
            [
                RecordRule::of(RecordRole::Outcome, 'PASS {name:rest}'),
                RecordRule::of(RecordRole::Diagnostic, 'FAIL {name:rest}'),
                RecordRule::of(RecordRole::Progress, 'step {completed:int}'),
                RecordRule::of(RecordRole::Progress, 'progress {completed:int}/{total:int}'),
                RecordRule::of(RecordRole::Summary, 'Tests: {total:int}, Failures: {failed:int}'),
            ],
            failureField: 'failed',
        );
        $contract = new OutputContract(
            OutputEncoding::Utf8,
            FramingType::Lines,
            '*',
            StreamUse::Separate,
            SummaryRule::RequiredTerminalRecord,
            EmptyRunPolicy::invalid(),
            EmptySelection::ConfigurationProblem,
        );

        return new DeclarativeReader($definition, $contract, 'reader-1');
    }

    private function stdout(int $offset, string $bytes): OutputFrame
    {
        return new OutputFrame(OutputStream::Stdout, $offset, $bytes);
    }
}
