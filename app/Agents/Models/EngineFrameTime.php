<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Dtos\FrameSettlement;
use App\Agents\Resources\EngineFrameTimeResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $frame_id
 * @property string $stack_id
 * @property CarbonImmutable $settled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentStackRecord $stack
 * @property-read StackMeasurementLog $stackMeasurementLog
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class EngineFrameTime extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settled_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Settles the frames of the log's stack in one statement, moving a frame's checkpoint that is there already. The time is
     * bound as its microsecond text, since an upsert skips the casts and a bound date keeps only whole seconds.
     *
     * @param  list<FrameSettlement>  $settlements
     */
    public static function create(StackMeasurementLog $log, array $settlements): void
    {
        $records = array_map(static fn (FrameSettlement $settlement) => self::recordOf($log, $settlement), $settlements);

        new self()->newQuery()->upsert($records, ['frame_id'], ['stack_id', 'settled_at']);
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): EngineFrameTimeResource
    {
        return EngineFrameTimeResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<StackMeasurementLog, $this>
     */
    public function stackMeasurementLog(): BelongsTo
    {
        return $this->belongsTo(StackMeasurementLog::class, 'stack_id', 'stack_id');
    }

    // ----------[ Internals ]----------

    /**
     * @return array{id: string, frame_id: string, stack_id: string, settled_at: string}
     */
    private static function recordOf(StackMeasurementLog $log, FrameSettlement $settlement): array
    {
        return [
            'id' => (string) Str::ulid(),
            'frame_id' => $settlement->frameId,
            'stack_id' => $log->stack_id,
            'settled_at' => $settlement->settledAt,
        ];
    }

    // ----------[ Scopes ]----------

    /**
     * The times of the frames.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function ofFrames(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('frame_id', $flatIds);
    }

    /**
     * The stack the record belongs to.
     *
     * @return BelongsTo<AgentStackRecord, $this>
     */
    public function stack(): BelongsTo
    {
        return $this->belongsTo(AgentStackRecord::class, 'stack_id');
    }
}
