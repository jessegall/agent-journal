<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Resources\RunResultConflictResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\RunOutcome;

/**
 * @property string $id
 * @property string $run_id
 * @property string $attempt_id
 * @property RunLogicalResult $kept_result
 * @property RunLogicalResult $offered_result
 * @property CarbonImmutable|null $created_at
 * @property-read RecordMetadata $record_metadata
 * @property-read ProcessRun $run
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('run_result_conflicts')]
final class RunResultConflict extends JournalModel
{
    use Linkable;

    public const ?string UPDATED_AT = null;

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'kept_result' => RunLogicalResult::class,
            'offered_result' => RunLogicalResult::class,
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(ProcessRun $run, RunOutcome $kept, RunLogicalResult $offered): self
    {
        $conflict = new self();
        $conflict->run_id = $run->id;
        $conflict->attempt_id = $kept->attempt_id;
        $conflict->kept_result = $kept->result;
        $conflict->offered_result = $offered;

        $conflict->save();

        return $conflict;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RunResultConflictResource
    {
        return RunResultConflictResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The run the record belongs to.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'run_id');
    }
}
