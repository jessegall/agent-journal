<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Data\OutputProblem;
use App\Deprecated\Processes\Dtos\OutputValidation;
use App\Deprecated\Processes\Dtos\ReplayedOutput;
use App\Deprecated\Processes\Dtos\ResultSource;
use App\Deprecated\Processes\Enums\InterpretationStatus;
use App\Deprecated\Processes\Enums\ProblemCode;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Exceptions\EvidenceRefused;
use App\Deprecated\Processes\Exceptions\RevisionImmutable;
use App\Deprecated\Processes\Models\Concerns\Api\OutputAssessmentRelationApi;
use App\Deprecated\Processes\Resources\OutputAssessmentResource;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Models\RuleRevision;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;
use Spatie\LaravelData\DataCollection;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\OutputAssessment;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $segment_run_id
 * @property string $reader_revision_id
 * @property string $rule_revision_id
 * @property InterpretationStatus $interpretation
 * @property ResultOutcome $outcome
 * @property DataCollection<int, OutputProblem> $problems
 * @property array<string,int> $counts
 * @property array<string,int> $final_offsets
 * @property string|null $replaces_assessment_id
 * @property CarbonImmutable $created_at
 * @property-read Project|null $project
 * @property-read ReaderRevision $readerRevision
 * @property-read RecordMetadata $record_metadata
 * @property-read OutputAssessment|null $replacesAssessment
 * @property-read Collection<int, ResultReceipt> $resultReceipts
 * @property-read int|null $result_receipts_count
 * @property-read ResultSource $result_source
 * @property-read RuleRevision $ruleRevision
 * @property-read SegmentRun $segmentRun
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class OutputAssessment extends JournalModel implements ProjectOwned
{
    use Linkable;
    use OutputAssessmentRelationApi;
    use ProjectMembership;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     *
     * @column counts array<string,int>
     * @column final_offsets array<string,int>
     */
    protected function casts(): array
    {
        return [
            'interpretation' => InterpretationStatus::class,
            'outcome' => ResultOutcome::class,
            'problems' => DataCollection::class.':'.OutputProblem::class,
            'counts' => 'array',
            'final_offsets' => 'array',
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $assessment) => $assessment->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * The next assessment of a segment: what the approved reader made of it and what the validator found, linked to the
     * assessment it replaces, if the segment had one.
     *
     * @param  Option<self>  $previous
     */
    public static function create(
        ProcessRun $run,
        SegmentRun $segment,
        RuleRevision $declaration,
        ReaderRevision $reader,
        ReplayedOutput $replayed,
        OutputValidation $validation,
        Option $previous,
    ): self {
        $outputAssessment = new self();
        $outputAssessment->setAssessment($run, $segment, $declaration, $reader, $replayed, $validation, $previous);
        $outputAssessment->save();

        return $outputAssessment;
    }

    // ----------[ Predicates ]----------

    public function isValid(): bool
    {
        return $this->interpretation === InterpretationStatus::Valid && $this->problems->items() === [];
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): OutputAssessmentResource
    {
        return OutputAssessmentResource::from($this);
    }

    // ----------[ Accessors ]----------

    /** @return Attribute<ResultSource, never> */
    protected function resultSource(): Attribute
    {
        return Accessor::get(fn () => new ResultSource(
            $this->segment_run_id,
            $this->reader_revision_id,
            $this->rule_revision_id,
        ));
    }

    // ----------[ Relations ]----------

    /**
     * The rule revision the output was assessed under.
     *
     * @return BelongsTo<RuleRevision, $this>
     */
    public function ruleRevision(): BelongsTo
    {
        return $this->belongsTo(RuleRevision::class);
    }

    /**
     * @return HasMany<ResultReceipt, $this>
     */
    public function resultReceipts(): HasMany
    {
        return $this->hasMany(ResultReceipt::class, 'output_assessment_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * @throws EvidenceRefused when the assessment is not valid
     */
    public function assertValid(): void
    {
        if (! $this->isValid()) {
            throw EvidenceRefused::notValid($this->id);
        }
    }

    /** @phpstan-assert !null $this->ruleRevision */
    public function assertHasRuleRevision(): void
    {
        $this->assertRelatedRecord('ruleRevision', RuleRevision::class);
    }

    /**
     * Refuses every edit: it stays as it was written.
     *
     * @throws RevisionImmutable
     */
    private function assertUnedited(): never
    {
        throw RevisionImmutable::result($this->id);
    }

    // ----------[ Internals ]----------

    /**
     * @param  list<OutputProblem>  $problems
     */
    private static function interpretationOf(array $problems): InterpretationStatus
    {
        if (! self::hasProblems($problems)) {
            return InterpretationStatus::Valid;
        }

        if (self::hasReaderFailure($problems)) {
            return InterpretationStatus::ReaderFailed;
        }

        return InterpretationStatus::Invalid;
    }

    /** @param list<OutputProblem> $problems */
    private static function hasReaderFailure(array $problems): bool
    {
        return array_any($problems, fn (OutputProblem $problem) => $problem->code === ProblemCode::ReaderFailed);
    }

    /**
     * @param  Option<self>  $previous
     */
    private function setAssessment(
        ProcessRun $run,
        SegmentRun $segment,
        RuleRevision $declaration,
        ReaderRevision $reader,
        ReplayedOutput $replayed,
        OutputValidation $validation,
        Option $previous,
    ): void {
        $this->project_id = $run->project_id;
        $this->segment_run_id = $segment->id;
        $this->reader_revision_id = $reader->id;
        $this->rule_revision_id = $declaration->id;
        $this->interpretation = self::interpretationOf($validation->problems);
        $this->outcome = $validation->outcome;
        $this->problems = OutputProblem::collect($validation->problems, DataCollection::class);
        $this->counts = $replayed->result->counts;
        $this->final_offsets = $replayed->consumed->offsets;
        $this->replaces_assessment_id = $previous->map(self::idOf(...))->getOrElse(null);
    }

    private static function idOf(self $assessment): string
    {
        return $assessment->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The assessments in the order they were made, the oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * The segment's assessments.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSegment(Builder $query, SegmentRun $segment): void
    {
        $query->where('segment_run_id', $segment->id);
    }

    /**
     * The reader revision the record belongs to.
     *
     * @return BelongsTo<ReaderRevision, $this>
     */
    public function readerRevision(): BelongsTo
    {
        return $this->belongsTo(ReaderRevision::class, 'reader_revision_id');
    }

    /**
     * The replaces assessment the record belongs to.
     *
     * @return BelongsTo<OutputAssessment, $this>
     */
    public function replacesAssessment(): BelongsTo
    {
        return $this->belongsTo(OutputAssessment::class, 'replaces_assessment_id');
    }

    /**
     * The segment run the record belongs to.
     *
     * @return BelongsTo<SegmentRun, $this>
     */
    public function segmentRun(): BelongsTo
    {
        return $this->belongsTo(SegmentRun::class, 'segment_run_id');
    }

    /**
     * @param  array<array-key, mixed>  $problems
     *
     * @phpstan-assert-if-true !array{} $problems
     */
    private static function hasProblems(array $problems): bool
    {
        return $problems !== [];
    }
}
