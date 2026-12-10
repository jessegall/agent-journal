<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadNumberedOutput;

use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\ReadOutputTail\ReadOutputTailCommand;
use App\Deprecated\Processes\Concerns\SummarizesSegments;
use App\Deprecated\Processes\Data\NumberedOutputRead;
use App\Deprecated\Processes\Data\OutputTail;
use App\Deprecated\Processes\Exceptions\OutputNumberUnknown;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\Commands\RecordEvidenceViews\RecordEvidenceViewsCommand;
use App\Deprecated\Shell\ShellRuleRegistry;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;
use App\Deprecated\Processes\Commands\ReadNumberedOutput\ReadNumberedOutputCommand;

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
