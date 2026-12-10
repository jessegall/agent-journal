<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Processes;

use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\DeclarativeReader;
use App\Deprecated\Processes\Dtos\OutputFrame;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Shell\Dtos\ProofSample;
use App\Deprecated\Shell\Dtos\ShippedReader;
use App\Deprecated\Shell\Dtos\ToolVersionReader;
use App\Deprecated\Shell\Enums\Outcome;
use App\Deprecated\Shell\Rules\ShippedReaderCatalogue;
use Tests\Deprecated\TestCase;

/**
 * Every shipped reader reads the samples it was proven on: a clean run passes, a run with findings is findings, and
 * an execution error is never read as either; a reader bound to one version is no reader for another.
 */
final class ShippedReadersTest extends TestCase
{
    public function test_each_sample_reads_as_the_branch_it_proves(): void
    {
        foreach (new ShippedReaderCatalogue()->all() as $reader) {
            foreach ($reader->samples() as $sample) {
                $this->assertSampleReadsAsItsBranch($reader, $sample);
            }
        }
    }

    public function test_every_reader_of_a_tool_the_project_locks_is_bound_to_the_version_installed_here(): void
    {
        $installed = ToolVersionReader::forProject(base_path());

        foreach (new ShippedReaderCatalogue()->all() as $reader) {
            if (str_ends_with($reader->versionSource, 'binary') || ! $installed->names($reader->versionSource)) {
                continue;
            }

            $this->assertTrue($installed->hasInstalled($reader->versionSource, $reader->version), $reader->tool);
        }
    }

    private function assertSampleReadsAsItsBranch(ShippedReader $reader, ProofSample $sample): void
    {
        $read = new DeclarativeReader($reader->reader, $reader->contract, "{$reader->tool}-{$reader->version}");
        $frame = new OutputFrame(OutputStream::Stdout, 0, $reader->outputOf($sample));
        $result = $read->finish($read->read(new ReaderCheckpoint(), $frame), $sample->end());
        $outcome = $reader->exits->outcomeOf($sample->exit);
        $accepted = $result->problems === [] && $outcome->acceptsClaim($result->claimed)
            && $outcome !== Outcome::ExecutionError;
        $name = "{$reader->tool} {$sample->file}";

        if (! $sample->provesABranch()) {
            $this->assertFalse($accepted, $name);

            return;
        }

        $this->assertSame([], array_map(fn ($problem) => $problem->explanation, $result->problems));
        $this->assertSame($sample->proves, $outcome->value);
        $condition = $outcome->acceptsClaim($result->claimed);
        $this->assertTrue(
            $condition,
            $name.'/'.$result->claimed->value,
        );
    }
}
