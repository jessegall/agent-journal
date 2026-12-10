<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Dtos\PublishedResult;
use App\Deprecated\Processes\Dtos\ResultSource;
use App\Deprecated\Processes\Dtos\VerifiedOutput;
use App\Deprecated\Processes\Enums\ResultOutcome;
use App\Deprecated\Processes\Events\ResultReceiptSuperseded;
use App\Deprecated\Processes\Resources\ResultReceiptResource;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Models\RuleRevision;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Models\ResultReceipt;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $process_run_id
 * @property string $segment_run_id
 * @property int $attempt
 * @property string $work_fingerprint
 * @property string $rule_revision_id
 * @property string $reader_revision_id
 * @property string $exit_policy_digest
 * @property string $manifest_digest
 * @property string $output_assessment_id
 * @property ResultOutcome $outcome
 * @property string|null $superseded_by_id
 * @property CarbonImmutable $published_at
 * @property-read OutputAssessment $outputAssessment
 * @property-read ProcessRun $processRun
 * @property-read Project|null $project
 * @property-read PublishedResult $published_result
 * @property-read ReaderRevision $readerRevision
 * @property-read RecordMetadata $record_metadata
 * @property-read ResultSource $result_source
 * @property-read RuleRevision $ruleRevision
 * @property-read SegmentRun $segmentRun
 * @property-read ResultReceipt|null $supersededBy
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ResultReceipt extends JournalModel implements ProjectOwned
{
    use Linkable;
    use ProjectMembership;

    public const string CREATED_AT = 'published_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'outcome' => ResultOutcome::class,
            'published_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The receipt of a verified output, bound to its run, segment, revisions, manifest and assessment.
     */
    public static function create(ProcessRun $run, VerifiedOutput $verified, string $exitPolicyDigest): self
    {
        $resultReceipt = new self();
        $resultReceipt->process_run_id = $run->id;
        $resultReceipt->setVerifiedOutput($verified, $exitPolicyDigest);
        $resultReceipt->saveAndAssert();

        return $resultReceipt;
    }

    // ----------[ Mutations ]----------

    /**
     * This receipt no longer stands: a newer one for the same segment replaced it.
     */
    public function supersedeBy(self $newer): void
    {
        $this->superseded_by_id = $newer->id;
        $this->saveAndAssert();
        $this->raise(new ResultReceiptSuperseded($this->id, $newer->id));
    }

    // ----------[ Predicates ]----------

    public function isCurrent(): bool
    {
        return $this->superseded_by_id === null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ResultReceiptResource
    {
        return ResultReceiptResource::from($this);
    }

    /**
     * This receipt as another domain reads it.
     */
    public function published(string $operation): PublishedResult
    {
        $publishedAt = $this->published_at->toImmutable();

        return new PublishedResult($this->id, $this->process_run_id, $operation, $this->outcome, $publishedAt);
    }

    // ----------[ Accessors ]----------

    /**
     * This receipt as another domain reads it, named by the operation its segment ran.
     *
     * @return Attribute<PublishedResult, never>
     */
    protected function publishedResult(): Attribute
    {
        return Accessor::get(function () {
            $operation = $this->segmentRun->operation;

            return $this->published($operation);
        });
    }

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
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Internals ]----------

    private function setVerifiedOutput(VerifiedOutput $verified, string $exitPolicyDigest): void
    {
        $this->project_id = $verified->run->project_id;
        $this->segment_run_id = $verified->segment->id;
        $this->attempt = $verified->segment->attempt;
        $this->work_fingerprint = $verified->run->plan_digest;
        $this->rule_revision_id = $verified->declaration->id;
        $this->reader_revision_id = $verified->result->reader_revision_id;
        $this->exit_policy_digest = $exitPolicyDigest;
        $this->manifest_digest = $verified->manifestDigest;
        $this->output_assessment_id = $verified->result->id;
        $this->outcome = $verified->result->outcome;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function current(Builder $query): void
    {
        $query->whereNull('superseded_by_id');
    }

    /**
     * The rows of the given segment run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSegmentRun(Builder $query, string $runId): void
    {
        $query->where('segment_run_id', $runId);
    }

    /**
     * The output assessment the record belongs to.
     *
     * @return BelongsTo<OutputAssessment, $this>
     */
    public function outputAssessment(): BelongsTo
    {
        return $this->belongsTo(OutputAssessment::class, 'output_assessment_id');
    }

    /**
     * The process run the record belongs to.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function processRun(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'process_run_id');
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
     * The rule revision the record belongs to.
     *
     * @return BelongsTo<RuleRevision, $this>
     */
    public function ruleRevision(): BelongsTo
    {
        return $this->belongsTo(RuleRevision::class, 'rule_revision_id');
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
     * The superseded by the record belongs to.
     *
     * @return BelongsTo<ResultReceipt, $this>
     */
    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(ResultReceipt::class, 'superseded_by_id');
    }
}
