<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Models\Concerns\Api\StackMeasurementLogRelationApi;
use App\Agents\Resources\StackMeasurementLogResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The engine's measurements of one agent stack: every measurement of the stack, such as when each frame settled,
 * hangs under it.
 *
 * @property-read Collection<int, EngineFrameTime> $frameTimes
 * @property-read int|null $frame_times_count
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[Table('engine_diagnostics')]
final class StackMeasurementLog extends JournalModel implements RootModel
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
     * When each of the stack's frames settled, by frame id.
     *
     * @return array<string, CarbonImmutable>
     */
    public function frameSettlements(): array
    {
        return $this->frameTimes->mapWithKeys(static fn (EngineFrameTime $time) => [$time->frame_id => $time->settled_at])->all();
    }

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

    // ----------[ Scopes ]----------

    /**
     * The diagnostics of these stacks.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofStacks(Builder $query, array $ids): void
    {
        $query->whereIn('stack_id', $ids);
    }
}
