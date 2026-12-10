<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadNumberedOutput;

use App\Support\Resolver\Attributes\Optional;
use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\EvidenceRange;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Processes\Concerns\SummarizesSegments;
use App\Processes\Data\NumberedOutputRead;
use App\Processes\Data\OutputTail;
use App\Processes\Exceptions\OutputNumberUnknown;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Shell\ShellRuleRegistry;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

/**
 * Reads a numbered output for its agent: the last lines of one stream of the segment that started last, which records
 * its own byte range, then how each segment ended, recording the envelope of every segment shown as read.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReadNumberedOutputHandler implements CommandHandler
{
    use InteractsWithBus;
    use SummarizesSegments;

    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return Generator<int, ReadOutputTailCommand|RecordEvidenceViewsCommand, OutputTail|int, NumberedOutputRead>
     *
     * @throws OutputNumberUnknown
     */
    public function handle(ReadNumberedOutputCommand $command): Generator
    {
        $stream = $command->stream;

        $number = $command->number;
        $found = $this->run->holdingOutputNumbered($number)->resolve();

        if ($found->isEmpty()) {
            throw OutputNumberUnknown::number($number);
        }

        $run = $found->get();

        $runId = $run->id;
        $tail = OutputTail::ofNoSegment($stream);
        // A run that ran no segment has no newest node: its read is the explicit empty one, still told to its agent.
        $newest = Option::fromValue($run->newestSegment);

        if ($newest->isDefined()) {
            $tail = yield from $this->childResult(new ReadOutputTailCommand(
                $runId,
                segment: $newest->get()->syntax_node,
                stream: $stream,
                lines: $command->lines,
            ));
        }

        $segments = $run->segments()->bySyntaxNodeThenAttempt()->limit(ProcessRun::SEGMENT_LIMIT)->get();

        yield $this->evidenceReadOf($run, $segments);

        $lines = array_values($segments->map(fn (SegmentRun $segment) => $this->describe($run, $segment))->all());

        return NumberedOutputRead::from(['run' => $runId, 'segments' => $lines, 'tail' => $tail]);
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     */
    private function evidenceReadOf(ProcessRun $run, Collection $segments): RecordEvidenceViewsCommand
    {
        $envelopes = array_values($segments->map($this->messageOf(...))->all());
        $shown = $run->outcome_version;

        return new RecordEvidenceViewsCommand($run->id, $envelopes, $shown);
    }

    private function messageOf(SegmentRun $segment): EvidenceRange
    {
        return EvidenceRange::message($segment->id);
    }

    private function describe(ProcessRun $run, SegmentRun $segment): string
    {
        $summary = $this->segmentSummaryOf($run, $segment);
        $code = $summary->code === null ? '' : " with code {$summary->code}";
        $result = $summary->result->describe();

        return "{$summary->operation} {$summary->end->value}{$code}".($result === '' ? '' : ": {$result}");
    }
}
