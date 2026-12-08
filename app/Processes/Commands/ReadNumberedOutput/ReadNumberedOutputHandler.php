<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Data\NumberedOutputRead;
use App\Processes\Data\OutputTail;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputSummaryWriter;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * Reads a numbered output for its agent: the last lines of one stream of the segment that started last, which records
 * its own byte range, then how each segment ended, recording the envelope of every segment shown as read.
 */
#[Atomic]
final readonly class ReadNumberedOutputHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProcessRunResolver::HOLDING_OUTPUT_NUMBERED, 'number')]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private OutputSummaryWriter $summaries,

    ) {}

    /**
     * @return Generator<int, ReadOutputTailCommand|RecordEvidenceReadsCommand, OutputTail|int, NumberedOutputRead>
     *
     * @throws OutputNumberUnknown
     */
    public function handle(ReadNumberedOutputCommand $command): Generator
    {
        $unknown = OutputNumberUnknown::number($command->number);
        $run = $this->run->resolve()->getOrThrow($unknown);

        $stream = $command->stream;

        $tail = OutputTail::ofNoSegment($stream);
        // A run that ran no segment has no newest node: its read is the explicit empty one, still told to its agent.
        $newest = Option::fromValue($run->newestSegment);

        if ($newest->isDefined()) {
            $tail = yield from $this->childResult(new ReadOutputTailCommand(
                $run->id,
                segment: $newest->get()->syntax_node,
                stream: $stream,
                lines: $command->lines,
            ));
        }

        $segments = $run->segments()->bySyntaxNodeThenAttempt()->limit(ProcessRun::SEGMENT_LIMIT)->get();

        yield $this->evidenceReadOf($run, $segments);

        $lines = array_values($segments->map(fn (SegmentRun $segment) => $this->describe($run, $segment))->all());

        return NumberedOutputRead::from(['run' => $run->id, 'segments' => $lines, 'tail' => $tail]);
    }

    /** @param Collection<int, SegmentRun> $segments */
    private function evidenceReadOf(ProcessRun $run, Collection $segments): RecordEvidenceReadsCommand
    {
        $envelopes = array_values($segments->map($this->messageOf(...))->all());
        $shown = $run->outcome_version;

        return new RecordEvidenceReadsCommand($run->id, $envelopes, $shown);
    }

    private function messageOf(SegmentRun $segment): EvidenceRange
    {
        return EvidenceRange::message($segment->id);
    }

    private function describe(ProcessRun $run, SegmentRun $segment): string
    {
        $summary = $this->summaries->segmentOf($run, $segment);
        $code = $summary->code === null ? '' : " with code {$summary->code}";
        $result = $summary->result->describe();

        return "{$summary->operation} {$summary->end->value}{$code}".($result === '' ? '' : ": {$result}");
    }
}
