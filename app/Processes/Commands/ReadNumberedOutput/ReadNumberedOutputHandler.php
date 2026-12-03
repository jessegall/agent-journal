<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Data\NumberedOutputRead;
use App\Processes\Data\OutputTail;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\RunOutcome;
use App\Processes\OutputSummaries;
use App\Processes\ProcessOutputAccess;
use App\Processes\Run\PartResult;
use App\Shell\Commands\RecordEvidenceReads\RecordEvidenceReadsCommand;
use Generator;

/**
 * Reads a numbered output for its agent: the last lines of one stream of the part that started last, which records
 * its own byte range, then how each part ended, recording the envelope of every part shown as read.
 */
#[AtomicChildren('The evidence describes the output the read returned.')]
final readonly class ReadNumberedOutputHandler implements CommandHandler
{
    public function __construct(private ProcessOutputAccess $outputs, private OutputSummaries $summaries) {}

    /**
     * @return Generator<int, ReadOutputTailCommand|RecordEvidenceReadsCommand, OutputTail|int, NumberedOutputRead>
     *
     * @throws OutputNumberUnknown
     */
    public function handle(ReadNumberedOutputCommand $command): Generator
    {
        $run = $this->outputs->runOf($command->number);
        $tail = OutputTail::ofNoPart($command->stream);

        // A run that ran no part has no newest node: its read is the explicit empty one, still told to its agent.
        if (PartRun::hasAnyOf($run->id)) {
            $newestNode = PartRun::resolveNewestNodeOf($run->id);
            $tail = yield new ReadOutputTailCommand($run->id, $newestNode, $command->stream, $command->lines);
        }

        $parts = $run->parts()->bySyntaxNodeThenAttempt()->limit(ProcessRun::PART_LIMIT)->get();
        $envelopes = array_values($parts->map($this->envelopeOf(...))->all());
        $shown = RunOutcome::resolveVersionOf($run->id);

        yield new RecordEvidenceReadsCommand($run->id, $envelopes, $shown);

        $lines = array_values($parts->map(fn (PartRun $part) => $this->describe($run, $part))->all());

        return NumberedOutputRead::from(['run' => $run->id, 'parts' => $lines, 'tail' => $tail]);
    }

    private function envelopeOf(PartRun $part): EvidenceRange
    {
        return EvidenceRange::envelope($part->id);
    }

    private function describe(ProcessRun $run, PartRun $part): string
    {
        $summary = $this->summaries->partOf($run, $part);
        $code = $summary->code === null ? '' : " with code {$summary->code}";
        $result = PartResult::fromReply($summary->partSummary)->describe();

        return "{$summary->operation} {$summary->end}{$code}".($result === '' ? '' : ": {$result}");
    }
}
