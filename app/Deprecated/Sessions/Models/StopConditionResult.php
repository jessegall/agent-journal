<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Dtos\StopConditionResultLine;
use App\Deprecated\Sessions\Enums\StopConditionResultType;
use App\Deprecated\Sessions\Resources\StopConditionResultResource;
use App\Deprecated\Support\Concerns\InsertsRecordSets;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Sessions\Models\StopVerification;

/**
 * @property string $id
 * @property string $stop_verification_id
 * @property string $condition_key
 * @property string $definition_hash
 * @property StopConditionResultType $status
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property int|null $exit_code
 * @property string|null $signal
 * @property string $summary
 * @property string|null $output
 * @property bool $truncated
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read StopVerification $attempt
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class StopConditionResult extends JournalModel
{
    use InsertsRecordSets;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StopConditionResultType::class,
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'exit_code' => 'integer',
            'truncated' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * @return BelongsTo<StopVerification, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(StopVerification::class, 'stop_verification_id');
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): StopConditionResultResource
    {
        return StopConditionResultResource::from($this);
    }

    /**
     * This result as an inspection shows it, under its condition's label; its raw output stays out.
     */
    public function line(string $label): StopConditionResultLine
    {
        $duration = $this->duration();

        return new StopConditionResultLine(
            $label,
            $this->status,
            $duration,
            $this->exit_code,
            $this->signal,
            $this->truncated,
            $this->summary,
        );
    }

    // ----------[ Internals ]----------

    private function duration(): int|null
    {
        if ($this->ended_at === null) {
            return null;
        }

        return (int) $this->started_at->diffInMilliseconds($this->ended_at);
    }

    // ----------[ Scopes ]----------

    /**
     * The results that still keep their raw output.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withOutput(Builder $query): void
    {
        $query->whereNotNull('output');
    }

    /**
     * The results recorded before the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function createdBefore(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('created_at', '<', $moment);
    }
}
