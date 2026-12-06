<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Data\NumberedOutputRead;
use App\Processes\Data\OutputTail;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputSummaryWriter;
use App\Processes\ProcessOutputAccess;
use App\Resolvers\Processes\RunOutcomeResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads a numbered output for its agent: the last lines of one stream of the segment that started last, which records
 * its own byte range, then how each segment ended, recording the envelope of every segment shown as read.
 */
#[AtomicChildren('The evidence describes the output the read returned.')]
final readonly class ReadNumberedOutputHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SegmentRunResolver $run,

        #[Resolver]
        private RunOutcomeResolver $outcome,

        // ----------[ Dependencies ]----------

        private ProcessOutputAccess $outputs,
        private OutputSummaryWriter $summaries,

    ) {}

    /**
     * @return Generator<int, ReadOutputTailCommand|RecordEvidenceReadsCommand, OutputTail|int, NumberedOutputRead>
     *
     * @throws OutputNumberUnknown
     */
    public function handle(ReadNumberedOutputCommand $command): Generator
    {
        $run = $this->outputs->runOf($command->number);
        $tail = OutputTail::ofNoSegment($command->stream);

        // A run that ran no segment has no newest node: its read is the explicit empty one, still told to its agent.
        if ($this->run->hasAnyFor($run->id)->resolve()) {
            $newestNode = $this->run->newestNodeFor($run->id)->resolve();

            $tail = yield from Child::result(new ReadOutputTailCommand(
                $run->id,
                $newestNode,
                $command->stream,
                $command->lines,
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
        $shown = $this->outcome->versionFor($run->id)->resolve();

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
