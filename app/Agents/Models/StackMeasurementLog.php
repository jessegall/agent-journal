<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Models\Concerns\Api\StackMeasurementLogRelationApi;
use App\Agents\Resources\StackMeasurementLogResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The engine's measurements of one agent stack: every measurement of the stack, such as when each frame settled,
 * hangs under it.
 *
 * @property string $id
 * @property string $stack_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AgentStackRecord $agentStackRecord
 * @property-read Collection<int, EngineFrameTime> $frameTimes
 * @property-read int|null $frame_times_count
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('engine_diagnostics')]
final class StackMeasurementLog extends JournalModel
{
    use Linkable;
    use StackMeasurementLogRelationApi;

    // ----------[ Constructors ]----------

    /**
     * The stack's diagnostics, made the first time the engine measures it. The caller has asked that it has none.
     */
    public static function create(string $stackId): self
    {
        $diagnostics = new self();
        $diagnostics->stack_id = $stackId;
        $diagnostics->saveAndAssert();

        return $diagnostics;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): StackMeasurementLogResource
    {
        return StackMeasurementLogResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<EngineFrameTime, $this>
     */
    public function frameTimes(): HasMany
    {
        return $this->hasMany(EngineFrameTime::class, 'stack_id', 'stack_id');
    }

    /**
     * @return BelongsTo<AgentStackRecord, $this>
     */
    public function agentStackRecord(): BelongsTo
    {
        return $this->belongsTo(AgentStackRecord::class, 'stack_id');
    }
}
