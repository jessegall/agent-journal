<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\Enums\InterpretationStatus;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Events\ReaderPositionAdvanced;
use App\Deprecated\Processes\Events\ReaderPositionFailed;
use App\Deprecated\Processes\Events\ReaderPositionRewound;
use App\Deprecated\Processes\Resources\ReaderPositionResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Models\ReaderRevision;

/**
 * @property string $id
 * @property string $segment_run_id
 * @property string $reader_revision_id
 * @property PositionPurpose $purpose
 * @property ReaderCheckpoint $checkpoint
 * @property InterpretationStatus $interpretation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ReaderRevision $readerRevision
 * @property-read RecordMetadata $record_metadata
 * @property-read SegmentRun $segmentRun
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ReaderPosition extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => PositionPurpose::class,
            'checkpoint' => ReaderCheckpoint::class,
            'interpretation' => InterpretationStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Gives the reader revision a position of the purpose in the segment, at the checkpoint. The caller has asked
     * that it has none yet.
     */
    public static function create(
        SegmentRun $segment,
        ReaderRevision $revision,
        PositionPurpose $purpose,
        ReaderCheckpoint $checkpoint,
    ): self {
        $position = new self();
        $position->segment_run_id = $segment->id;
        $position->reader_revision_id = $revision->id;
        $position->purpose = $purpose;
        $position->checkpoint = $checkpoint;
        $position->interpretation = InterpretationStatus::Provisional;

        $position->saveAndAssert();

        return $position;
    }

    // ----------[ Mutations ]----------

    /**
     * The reader broke on this segment (an exception, its time budget or an oversized record); capture goes on and a
     * restart resumes from the last committed offset.
     */
    public function markFailed(): void
    {
        $this->interpretation = InterpretationStatus::ReaderFailed;
        $this->saveAndAssert();
        $this->raise(new ReaderPositionFailed($this->id));
    }

    /**
     * A replay starts again from the checkpoint the assessment consumed, its interpretation provisional again.
     */
    public function rewindTo(ReaderCheckpoint $consumed): void
    {
        $this->checkpoint = $consumed;
        $this->interpretation = InterpretationStatus::Provisional;
        $this->saveAndAssert();
        $this->raise(new ReaderPositionRewound($this->id));
    }

    /**
     * The reader moved on to the checkpoint given.
     */
    public function advance(ReaderCheckpoint $checkpoint): void
    {
        $this->checkpoint = $checkpoint;
        $this->saveAndAssert();
        $this->raise(new ReaderPositionAdvanced($this->id));
    }

    // ----------[ Predicates ]----------

    public function hasFailed(): bool
    {
        return $this->interpretation === InterpretationStatus::ReaderFailed;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReaderPositionResource
    {
        return ReaderPositionResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The reader revision's position on the segment for that purpose.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPurpose(
        Builder $query,
        SegmentRun $segment,
        ReaderRevision $revision,
        PositionPurpose $purpose,
    ): void {
        $query->where('segment_run_id', $segment->id)
            ->where('reader_revision_id', $revision->id)
            ->where('purpose', $purpose);
    }

    /**
     * The rows of the given purpose.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPurpose(Builder $query, PositionPurpose $purpose): void
    {
        $query->where('purpose', $purpose);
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
     * The rows by updated at descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestUpdatedFirst(Builder $query): void
    {
        $query->orderByDesc('updated_at');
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
     * The segment run the record belongs to.
     *
     * @return BelongsTo<SegmentRun, $this>
     */
    public function segmentRun(): BelongsTo
    {
        return $this->belongsTo(SegmentRun::class, 'segment_run_id');
    }
}
