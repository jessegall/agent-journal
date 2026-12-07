<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Models\Concerns\Relations\EngineDiagnosticsFrameTimesRelation;
use App\Agents\Resources\EngineDiagnosticsResource;
use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The engine's measurements of one agent stack: every measurement of the stack, such as when each frame settled,
 * hangs under it.
 *
 * @property string $id
 * @property string $stack_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('engine_diagnostics')]
final class EngineDiagnostics extends JournalModel implements RootModel
{
    use EngineDiagnosticsFrameTimesRelation;
    use InsertsAbsentRecords;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * The stack's diagnostics, made the first time the engine measures it.
     */
    public static function openFor(string $stackId): void
    {
        $diagnostics = new self();
        $diagnostics->stack_id = $stackId;
        $diagnostics->insertIfAbsent();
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
    public function asResource(): EngineDiagnosticsResource
    {
        return EngineDiagnosticsResource::from($this);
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
     * @param  list<string>  $stackIds
     */
    #[Scope]
    protected function ofStacks(Builder $query, array $stackIds): void
    {
        $query->whereIn('stack_id', $stackIds);
    }
}
