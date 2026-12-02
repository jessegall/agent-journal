<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Api\Processes\OutputTail;
use App\Bus\Contracts\CommandBus;
use App\CommandRules\Enums\EvidenceSource;
use App\CommandRules\Models\EvidenceRead;
use App\Processes\Commands\ReadNumberedOutput\ReadNumberedOutputCommand;
use App\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Processes\Data\PartKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\ProcessOutput;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent reads an output by the number it was given: the command of the run that started last, with no part to
 * name; a number no run of its holds is refused by name.
 */
#[TestsCommand(ReadNumberedOutputCommand::class)]
final class ReadNumberedOutputTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_number_reads_the_command_of_its_run_that_started_last(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'cat composer.json && cat composer.lock')
            ->runningPart('Build', new PartKey(1, 1, 'cat'))
            ->runningPart('Build', new PartKey(2, 1, 'cat'))
            ->outputNumbered('Build')
            ->processRunCalled('Build');
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new RecordRunChunkCommand($run->id, 2, 1, 'cat', OutputStream::Stdout, 0, base64_encode("second\n")));
        $number = ProcessOutput::findOfRun($run->id)?->number;

        $read = $bus->run(new ReadNumberedOutputCommand((int) $number, OutputStream::Stdout, 5));

        $this->assertSame([$run->id, 'second', 2], [$read->run, $read->tail->text, count($read->parts)]);
    }

    public function test_a_run_that_ran_no_part_reads_as_its_explicit_empty_output(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'cat composer.json')
            ->outputNumbered('Build')
            ->processRunCalled('Build');
        $number = (int) ProcessOutput::findOfRun($run->id)?->number;

        $read = $this->app->make(CommandBus::class)->run(new ReadNumberedOutputCommand($number, OutputStream::Stdout, 5));

        $this->assertEquals([[], OutputTail::ofNoPart(OutputStream::Stdout)], [$read->parts, $read->tail]);
    }

    public function test_a_read_records_the_envelope_of_every_part_and_the_stream_it_showed(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'cat composer.json')
            ->runningPart('Build', new PartKey(1, 1, 'cat'))
            ->outputNumbered('Build')
            ->processRunCalled('Build');
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new RecordRunChunkCommand($run->id, 1, 1, 'cat', OutputStream::Stdout, 0, base64_encode("first\n")));

        $bus->run(new ReadNumberedOutputCommand((int) ProcessOutput::findOfRun($run->id)?->number, OutputStream::Stdout, 5));

        $sources = EvidenceRead::query()->where('process_run_id', $run->id)->pluck('source')->all();
        $this->assertEqualsCanonicalizing([EvidenceSource::Envelope, EvidenceSource::of(OutputStream::Stdout)], $sources);
    }

    public function test_a_number_no_run_holds_is_refused(): void
    {
        $this->journal->owner()->agent('Runner')->actAs('Runner');

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(
                new ReadNumberedOutputCommand(999, OutputStream::Stdout, 5),
            ),
            OutputNumberUnknown::class,
        );
    }
}
