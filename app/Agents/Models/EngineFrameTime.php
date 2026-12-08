<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Resources\EngineFrameTimeResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $frame_id
 * @property string $stack_id
 * @property CarbonImmutable $settled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentStackRecord $stack
 *
 * @mixin \Eloquent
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

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): EngineFrameTimeResource
    {
        return EngineFrameTimeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The times of the frames.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofFrames(Builder $query, array $ids): void
    {
        $query->whereIn('frame_id', $ids);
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
