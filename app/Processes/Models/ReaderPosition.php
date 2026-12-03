<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Enums\InterpretationStatus;
use App\Processes\Enums\PositionPurpose;
use App\Processes\Events\ReaderPositionAdvanced;
use App\Processes\Events\ReaderPositionFailed;
use App\Processes\Events\ReaderPositionRewound;
use App\Processes\Resources\ReaderPositionResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $part_run_id
 * @property string $reader_revision_id
 * @property PositionPurpose $purpose
 * @property ReaderCheckpoint $checkpoint
 * @property InterpretationStatus $interpretation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ReaderPosition extends JournalModel implements ReadableModel
{
    use BoundedReads;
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

    // ----------[ Mutations ]----------

    /**
     * The reader broke on this part (an exception, its time budget or an oversized record); capture goes on and a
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReaderPositionResource
    {
        return ReaderPositionResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The part's position of the purpose for the reader revision, made at the checkpoint when it is new.
     */
    private static function madeFor(
        PartRun $part,
        ReaderRevision $revision,
        PositionPurpose $purpose,
        ReaderCheckpoint $checkpoint,
    ): self {
        $position = new self();
        $position->part_run_id = $part->id;
        $position->reader_revision_id = $revision->id;
        $position->purpose = $purpose;
        $position->checkpoint = $checkpoint;
        $position->interpretation = InterpretationStatus::Provisional;

        $position->setAttribute($position->getKeyName(), $position->newUniqueId());
        $position->insertIfAbsent();

        return self::query()->forPurpose($part, $revision, $purpose)->sole();
    }

    // ----------[ Queries ]----------

    /**
     * The live position of a reader in a part, started empty the first time.
     */
    public static function findOf(PartRun $part, ReaderRevision $revision): self
    {
        return self::madeFor($part, $revision, PositionPurpose::Live, new ReaderCheckpoint());
    }

    /**
     * A replay's own position, apart from the live one: it starts again from the first byte each time.
     */
    public static function findReplayOf(PartRun $part, ReaderRevision $revision, ReaderCheckpoint $consumed): self
    {
        return self::madeFor($part, $revision, PositionPurpose::Replay, $consumed);
    }

    // ----------[ Scopes ]----------

    /**
     * The reader revision's position on the part for that purpose.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forPurpose(
        Builder $query,
        PartRun $part,
        ReaderRevision $revision,
        PositionPurpose $purpose,
    ): void {
        $query->where('part_run_id', $part->id)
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
     * The rows of the given part run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofPartRun(Builder $query, string $runId): void
    {
        $query->where('part_run_id', $runId);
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
}
