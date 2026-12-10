<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Data\OutputRecord;
use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\Dtos\OutputFrame;
use App\Deprecated\Processes\Dtos\ReaderResult;
use App\Deprecated\Processes\Dtos\ReadProgress;
use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Enums\ClaimedOutcome;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Enums\ProblemCode;
use App\Deprecated\Processes\Support\CheckpointBuilder;
use App\Deprecated\Processes\Support\LineNormalizer;
use App\Deprecated\Records\Enums\RecordRole;
use App\Deprecated\Shell\Attributes\DecodesAnyJson;
use App\Deprecated\Shell\Data\OutputContract;
use App\Deprecated\Shell\Data\ReaderDefinition;
use App\Deprecated\Shell\Enums\FramingType;
use App\Deprecated\Shell\Enums\OutputEncoding;
use App\Deprecated\Shell\Enums\StreamUse;
use App\Deprecated\Shell\Enums\SummaryRule;

/**
 * Reads a segment's committed output with one declarative definition under its output contract. Each stream is decoded apart: a line is read once, when its newline arrives, so a line or a character
 * split across chunks is never cut and stdout and stderr are never joined. Every substantive line must be accounted
 * for by a rule; any other line, encoding fault or limit becomes a problem, and all problems are kept together.
 *
 * @deprecated
 */
final readonly class DeclarativeReader
{
    public function __construct(
        private ReaderDefinition $definition,
        private OutputContract $contract,
        private string $revision,
        private LineNormalizer $normalizer = new LineNormalizer(),
    ) {}

    public function read(ReaderCheckpoint $from, OutputFrame ...$frames): ReaderCheckpoint
    {
        $builder = new CheckpointBuilder($from, $this->revision);
        $deadline = hrtime(true) + $this->definition->millisecondBudget * 1_000_000;

        foreach ($frames as $frame) {
            if ($this->hasReachedDeadline($deadline)) {
                $builder->problemOfWholeOutput(ProblemCode::ReaderFailed, 'The reader ran past its time budget.');

                break;
            }

            $this->readFrame($builder, $frame);
        }

        return $builder->build();
    }

    public function finish(ReaderCheckpoint $at, SegmentEnd $end): ReaderResult
    {
        $builder = new CheckpointBuilder($at, $this->revision);

        foreach ($builder->streamsWithPending() as $stream) {
            $this->readLastLine($builder, OutputStream::from($stream));
        }

        if (! $end->hasEnded()) {
            $builder->problemOfWholeOutput(
                ProblemCode::OutputIncomplete,
                'The segment has not ended, so its output is not whole.',
            );
        }

        return $this->finishedResult($builder);
    }

    private function finishedResult(CheckpointBuilder $builder): ReaderResult
    {
        $checkpoint = $builder->build();
        $summaries = $checkpoint->recordsOf(RecordRole::Summary);
        $this->validateSummaries($builder, $summaries);
        $summary = $this->summary($summaries);
        $counts = $this->countsOf($builder, $summary);
        $progress = $this->progressOf($builder, $checkpoint, $summary);
        $final = $builder->build();

        $claimed = $this->claimOf($summary, $final->recordsOf(RecordRole::Outcome), $final->records === []);

        return new ReaderResult($final->records, $final->problems, $counts, $progress, $claimed);
    }

    private function readFrame(CheckpointBuilder $builder, OutputFrame $frame): void
    {
        if ($this->hasUnexpectedMergedStream($frame)) {
            $explanation = 'Merged output arrived although the contract keeps stdout and stderr apart.';

            $builder->problem(
                ProblemCode::OutputAmbiguous,
                $frame->stream,
                $frame->offset,
                $frame->end(),
                $explanation,
            );

            return;
        }

        $expected = $builder->offsetOf($frame->stream);

        if ($this->endsBeforeCheckpoint($frame, $expected)) {
            return;
        }

        if ($this->startsAfterCheckpoint($frame, $expected)) {
            $explanation = 'Bytes are missing between two committed chunks.';
            $builder->problem(ProblemCode::OutputIncomplete, $frame->stream, $expected, $frame->offset, $explanation);
            $expected = $frame->offset;
        }

        $pending = $builder->pendingOf($frame->stream);
        $bytes = $pending.substr($frame->bytes, $expected - $frame->offset);
        $this->readLines($builder, $frame->stream, $expected - strlen($pending), $bytes);
    }

    /**
     * Reads every complete line of the bytes and holds the unfinished rest until the next chunk or the end.
     */
    private function readLines(CheckpointBuilder $builder, OutputStream $stream, int $start, string $bytes): void
    {
        $lineStart = 0;

        while (($newline = strpos($bytes, "\n", $lineStart)) !== false) {
            $this->readLine($builder, $stream, $start + $lineStart, substr($bytes, $lineStart, $newline - $lineStart));
            $lineStart = $newline + 1;
        }

        $rest = substr($bytes, $lineStart);

        if ($this->hasOversizeRemainder($rest)) {
            $explanation = 'A record is longer than the reader allows.';

            $end = $start + strlen($bytes);

            $builder->problem(
                ProblemCode::RecordLimit,
                $stream,
                $start + $lineStart,
                $end,
                $explanation,
            );

            $rest = '';
        }

        $builder->holdUntilMore($stream, $rest, $start + strlen($bytes));
    }

    /**
     * At the end, the unfinished line of a stream is a record only when the framing lets the end close a line.
     */
    private function readLastLine(CheckpointBuilder $builder, OutputStream $stream): void
    {
        $rest = $builder->pendingOf($stream);
        $start = $builder->offsetOf($stream) - strlen($rest);
        $builder->holdUntilMore($stream, '', $builder->offsetOf($stream));

        if ($this->contract->framing !== FramingType::Lines) {
            $explanation = 'The output ended inside a record.';
            $builder->problem(ProblemCode::OutputIncomplete, $stream, $start, $start + strlen($rest), $explanation);

            return;
        }

        $this->readLine($builder, $stream, $start, $rest);
    }

    private function readLine(CheckpointBuilder $builder, OutputStream $stream, int $start, string $bytes): void
    {
        $end = $start + strlen($bytes);

        if ($this->hasOversizeRecord($bytes)) {
            $builder->problem(
                ProblemCode::RecordLimit,
                $stream,
                $start,
                $end,
                'A record is longer than the reader allows.',
            );

            return;
        }

        if ($this->hasInvalidUtf8($bytes)) {
            $builder->problem(ProblemCode::OutputEncoding, $stream, $start, $end, 'The bytes are not valid UTF-8.');

            return;
        }

        $line = $this->lineOf($this->normalizer->normalize($bytes));

        if ($this->isBlankLine($line)) {
            return;
        }

        if ($this->normalizer->hasUnsupportedControl($line)) {
            $this->unrecognized($builder, $stream, $start, $end);

            return;
        }

        $rule = $this->definition->ruleFor($line);

        if ($rule === null) {
            $this->unrecognized($builder, $stream, $start, $end);

            return;
        }

        $builder->record(new OutputRecord($stream, $start, $end, $rule->role, $rule->captures($line)));
    }

    private function unrecognized(CheckpointBuilder $builder, OutputStream $stream, int $start, int $end): void
    {
        $builder->problem(
            ProblemCode::OutputUnrecognized,
            $stream,
            $start,
            $end,
            'No reader rule accounts for this line.',
        );
    }

    /**
     * A JSON-lines record is matched as its top-level fields written key=value in their order; other framings read the
     * line as it is. The keys are the tool's own JSON, which the journal does not name.
     */
    #[DecodesAnyJson]
    private function lineOf(string $line): string
    {
        if ($this->contract->framing !== FramingType::JsonLines) {
            return $line;
        }

        $fields = json_decode($line, true);

        if (! $this->isFieldsArray($fields)) {
            return "\x01".$line;
        }

        $pairs = [];

        foreach ($fields as $key => $configuredField) {
            $pairs[] = $key.'='.($this->fieldText($configuredField));
        }

        return implode(' ', $pairs);
    }

    /**
     * @param  list<OutputRecord>  $summaries
     */
    private function validateSummaries(CheckpointBuilder $builder, array $summaries): void
    {
        if ($this->isMissingRequiredSummary($summaries)) {
            $builder->problemOfWholeOutput(ProblemCode::SummaryMissing, 'The output has no terminal summary.');
        }

        $distinct = array_unique(array_map(fn (OutputRecord $summary) => serialize($summary->captures), $summaries));

        if ($this->hasConflictingIdentities($distinct)) {
            $builder->problemOfWholeOutput(ProblemCode::SummaryConflict, 'The output has summaries that disagree.');
        }
    }

    /**
     * The summary's counts as written; they are never clamped, and a partition that does not add up is a problem.
     *
     * @return array<string, int>
     */
    private function countsOf(CheckpointBuilder $builder, OutputRecord|null $summary = null): array
    {
        if ($summary === null) {
            return [];
        }

        $counts = [];
        $total = $this->definition->totalField;

        $fields = $total === null ? $this->definition->countFields : [
            ...$this->definition->countFields,
            $total,
        ];

        foreach ($fields as $field) {
            $count = $summary->count($field);

            if ($count !== null) {
                $counts[$field] = $count;
            }
        }

        $hasTotal = $total !== null && isset($counts[$total]);

        if ($hasTotal) {
            $segments = array_sum(array_intersect_key($counts, array_flip($this->definition->countFields)));

            $countsDisagree = $segments !== $counts[$total];

            if ($countsDisagree) {
                $builder->problemOfWholeOutput(
                    ProblemCode::CountsInvalid,
                    'The summary counts do not add up to its total.',
                );
            }
        }

        return $counts;
    }

    private function progressOf(
        CheckpointBuilder $builder,
        ReaderCheckpoint $checkpoint,
        OutputRecord|null $summary = null,
    ): ReadProgress {
        $progress = $checkpoint->progress();

        if ($progress->isPastItsTotal()) {
            $builder->problemOfWholeOutput(ProblemCode::CountsInvalid, 'Progress counts more steps than its total.');
        }

        $totalField = $this->definition->totalField;

        $hasNoComparableTotal = $totalField === null || $summary === null || $progress->total === null;

        if ($hasNoComparableTotal) {
            return $progress;
        }

        $summaryTotal = $summary->count($totalField);

        if ($this->hasMismatchedProgressTotal($progress, $summaryTotal)) {
            $builder->problemOfWholeOutput(
                ProblemCode::ProgressTotalStale,
                'The progress total differs from the summary.',
            );
        }

        return $progress;
    }

    private function hasMismatchedProgressTotal(ReadProgress $progress, int|null $summaryTotal = null): bool
    {
        return $summaryTotal !== null && $progress->total !== $summaryTotal;
    }

    /**
     * What the output claims: the summary's failure count where the reader names one, else the last outcome line by
     * the passed or failed group it fills, else success for an empty output the contract allows as one.
     *
     * @param  list<OutputRecord>  $outcomes
     */
    private function claimOf(OutputRecord|null $summary, array $outcomes, bool $isEmpty): ClaimedOutcome
    {
        $summaryClaim = $this->summaryClaimOf($summary);

        if ($summaryClaim !== ClaimedOutcome::Unknown) {
            return $summaryClaim;
        }

        if ($this->hasOutcomes($outcomes)) {
            return $outcomes[array_key_last($outcomes)]->claimedOutcome();
        }

        if ($this->allowsEmptyResult($isEmpty)) {
            return ClaimedOutcome::Passed;
        }

        return ClaimedOutcome::Unknown;
    }

    /**
     * What the summary's failure count claims, unknown when the reader names no count or the output has no summary.
     */
    private function summaryClaimOf(OutputRecord|null $summary = null): ClaimedOutcome
    {
        $field = $this->definition->failureField;

        if ($this->hasNoSummaryField($field, $summary)) {
            return ClaimedOutcome::Unknown;
        }

        $failures = $summary->count($field);

        if ($failures === null) {
            return ClaimedOutcome::Unknown;
        }

        if ($this->hasNoFailures($failures)) {
            return ClaimedOutcome::Passed;
        }

        return ClaimedOutcome::Failed;
    }

    /**
     * @param  list<OutputRecord>  $summaries
     */
    private function summary(array $summaries): OutputRecord|null
    {
        if (! $this->hasSummaries($summaries)) {
            return null;
        }

        return $summaries[array_key_last($summaries)];
    }

    private function fieldText(mixed $configuredField): string
    {
        if (! $this->isScalarField($configuredField)) {
            return 'object';
        }

        return var_export($configuredField, true);
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $fields */
    private function isFieldsArray(mixed $fields): bool
    {
        return is_array($fields);
    }

    /**
     * @param  array<array-key, mixed>  $outcomes
     *
     * @phpstan-assert-if-true !array{} $outcomes
     */
    private function hasOutcomes(array $outcomes): bool
    {
        return $outcomes !== [];
    }

    /**
     * @param  array<array-key, mixed>  $summaries
     *
     * @phpstan-assert-if-true !array{} $summaries
     */
    private function hasSummaries(array $summaries): bool
    {
        return $summaries !== [];
    }

    private function hasOversizeRemainder(string $rest): bool
    {
        return strlen($rest) > $this->definition->maxRecordBytes;
    }

    private function hasOversizeRecord(string $bytes): bool
    {
        return strlen($bytes) > $this->definition->maxRecordBytes;
    }

    /** @param  array<array-key, mixed>  $distinct */
    private function hasConflictingIdentities(array $distinct): bool
    {
        return count($distinct) > 1;
    }

    private function endsBeforeCheckpoint(OutputFrame $frame, int $expected): bool
    {
        return $frame->end() <= $expected;
    }

    private function startsAfterCheckpoint(OutputFrame $frame, int $expected): bool
    {
        return $frame->offset > $expected;
    }

    private function hasReachedDeadline(mixed $deadline): bool
    {
        return hrtime(true) > $deadline;
    }

    private function hasUnexpectedMergedStream(OutputFrame $frame): bool
    {
        return $frame->stream === OutputStream::Merged && $this->contract->streams === StreamUse::Separate;
    }

    private function hasInvalidUtf8(string $bytes): bool
    {
        return $this->contract->encoding === OutputEncoding::Utf8 && ! mb_check_encoding($bytes, 'UTF-8');
    }

    private function isBlankLine(string $line): bool
    {
        return trim($line) === '';
    }

    /**
     * @param  array<array-key, mixed>  $summaries
     *
     * @phpstan-assert-if-true =array{} $summaries
     */
    private function isMissingRequiredSummary(array $summaries): bool
    {
        return $summaries === [] && $this->contract->summary === SummaryRule::RequiredTerminalRecord;
    }

    private function allowsEmptyResult(bool $isEmpty): bool
    {
        return $isEmpty && $this->contract->allowsEmptySuccess();
    }

    /**
     * @phpstan-assert-if-false !=null $field
     * @phpstan-assert-if-false !=null $summary
     */
    private function hasNoSummaryField(mixed $field, OutputRecord|null $summary = null): bool
    {
        return $field === null || $summary === null;
    }

    private function hasNoFailures(mixed $failures): bool
    {
        return $failures === 0;
    }

    private function isScalarField(mixed $configuredField): bool
    {
        return is_scalar($configuredField);
    }
}
