<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Mcp\Concerns\Linkable;
use App\Processes\Data\ProcessEventFacts;
use App\Processes\Resources\ProcessEventResource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $process_run_id
 * @property int $sequence
 * @property string $type
 * @property ProcessEventFacts $payload
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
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
            'payload' => ProcessEventFacts::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The run's event at this place in its sequence.
     */
    public static function create(ProcessRun $run, int $sequence, ProcessEventFacts $facts): self
    {
        $processEvent = new self();
        $processEvent->process_run_id = $run->id;
        $processEvent->sequence = $sequence;
        $processEvent->type = $facts->type;
        $processEvent->payload = $facts;
        $processEvent->save();

        return $processEvent;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProcessEventResource
    {
        return ProcessEventResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRun(Builder $query, ProcessRun $run): void
    {
        $query->where('process_run_id', $run->id);
    }

    // ----------[ Scopes ]----------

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
}
