<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Data\ProcessEventFact;
use App\Deprecated\Processes\Resources\ProcessEventResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\ProcessRun;

/**
 * @property string $id
 * @property string $process_run_id
 * @property int $sequence
 * @property string $type
 * @property ProcessEventFact $payload
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ProcessRun $processRun
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProcessEvent extends JournalModel
{
    use Linkable;

    public const string OPERATIONAL_ERROR = 'operational_error';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'payload' => ProcessEventFact::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The run's event at this place in its sequence.
     */
    public static function create(ProcessRun $run, int $sequence, ProcessEventFact $facts): self
    {
        $processEvent = new self();
        $processEvent->process_run_id = $run->id;
        $processEvent->sequence = $sequence;
        $processEvent->type = $facts->type;
        $processEvent->payload = $facts;
        $processEvent->save();

        return $processEvent;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProcessEventResource
    {
        return ProcessEventResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRun(Builder $query, ProcessRun $run): void
    {
        $query->where('process_run_id', $run->id);
    }

    /**
     * The event at that place in its run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atSequence(Builder $query, int $sequence): void
    {
        $query->where('sequence', $sequence);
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
}
