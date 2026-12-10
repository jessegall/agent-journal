<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\ReadNumberedOutput\ReadNumberedOutputCommand;
use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Deprecated\Processes\Data\OutputTail;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Exceptions\OutputNumberUnknown;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Models\EvidenceRead;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An agent reads an output by the number it was given: the command of the run that started last, with no segment to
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
            ->runningSegment('Build', new SegmentKey(1, 1, 'cat'))
            ->runningSegment('Build', new SegmentKey(2, 1, 'cat'))
            ->outputNumbered('Build')
            ->processRunCalled('Build');
        $bus = $this->app->make(CommandBus::class);
        $bus->run(
            new RecordRunChunkCommand($run->id, node: 2, attempt: 1, operation: 'cat', stream: OutputStream::Stdout, offset: 0, bytes: base64_encode("second\n")),
        );
        $number = ProcessOutput::query()->ofRun($run->id)->first()?->number;

        $read = $bus->run(
            new ReadNumberedOutputCommand(number: (int) $number, stream: OutputStream::Stdout, lines: 5),
        )->get();

        $this->assertSame([$run->id, 'second', 2], [$read->run, $read->tail->text, count($read->segments)]);
    }

    public function test_a_run_that_ran_no_segment_reads_as_its_explicit_empty_output(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'cat composer.json')
            ->outputNumbered('Build')
            ->processRunCalled('Build');
        $number = (int) ProcessOutput::query()->ofRun($run->id)->first()?->number;

        $read = $this->app->make(CommandBus::class)->run(
            new ReadNumberedOutputCommand(number: $number, stream: OutputStream::Stdout, lines: 5),
        )->get();

        $this->assertEquals([[], OutputTail::ofNoSegment(OutputStream::Stdout)], [$read->segments, $read->tail]);
    }

    public function test_a_read_records_the_message_of_every_segment_and_the_stream_it_showed(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Build', 'cat composer.json')
            ->runningSegment('Build', new SegmentKey(1, 1, 'cat'))
            ->outputNumbered('Build')
            ->processRunCalled('Build');
        $bus = $this->app->make(CommandBus::class);
        $bus->run(
            new RecordRunChunkCommand($run->id, node: 1, attempt: 1, operation: 'cat', stream: OutputStream::Stdout, offset: 0, bytes: base64_encode("first\n")),
        );

        $number = (int) ProcessOutput::query()->ofRun($run->id)->first()?->number;
        $bus->run(
            new ReadNumberedOutputCommand(
                number: $number,
                stream: OutputStream::Stdout,
                lines: 5,
            ),
        );

        $sources = EvidenceRead::query()->where('process_run_id', $run->id)->pluck('source')->all();
        $this->assertEqualsCanonicalizing(
            [EvidenceSource::Message, EvidenceSource::of(OutputStream::Stdout)],
            $sources,
        );
    }

    public function test_a_number_no_run_holds_is_refused(): void
    {
        $this->journal->owner()->agent('Runner')->actAs('Runner');

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(
                new ReadNumberedOutputCommand(number: 999, stream: OutputStream::Stdout, lines: 5),
            ),
            OutputNumberUnknown::class,
        );
    }

    public function test_another_actors_number_is_refused_like_an_unknown_one(): void
    {
        $journal = $this->journal->owner()->agent('Runner')->agent('Peer')->actAs('Runner');
        $number = $journal->createProcessRun('Read', 'cat composer.json')->createProcessOutput()->number;
        $journal->actAs('Peer');

        $this->assertThrows(
            fn () => $this->app->make(CommandBus::class)->run(
                new ReadNumberedOutputCommand(number: $number, stream: OutputStream::Stdout, lines: 5),
            ),
            OutputNumberUnknown::class,
        );
    }
}
