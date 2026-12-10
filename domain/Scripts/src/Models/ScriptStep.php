<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\States\Engine\Dtos\StepOutcome;
use App\Deprecated\States\Engine\Enums\StepStatus;
use Carbon\CarbonImmutable;
use Domain\Scripts\Resources\ScriptStepResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Domain\Scripts\Models\ScriptRun;

/**
 * @property string $id
 * @property string $script_run_id
 * @property string $step_reference
 * @property StepStatus $status
 * @property string|null $port
 * @property string|null $evidence
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read StepOutcome $outcome
 * @property-read ScriptRun $profileRun
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('script_steps')]
final class ScriptStep extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => StepStatus::class];
    }

    // ----------[ Constructors ]----------

    public static function create(ScriptRun $run, string $reference, StepOutcome $outcome): self
    {
        $result = new self();
        $result->script_run_id = $run->id;
        $result->step_reference = $reference;
        $result->status = $outcome->status;
        $result->port = $outcome->port;
        $result->evidence = $outcome->evidence;
        $result->save();

        return $result;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ScriptStepResource
    {
        return ScriptStepResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<StepOutcome, never>
     */
    protected function outcome(): Attribute
    {
        return Accessor::get(fn () => StepOutcome::reported($this->status, $this->port, $this->evidence));
    }

    // ----------[ Scopes ]----------

    /**
     * The result of the step of that reference.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forStep(Builder $query, string $reference): void
    {
        $query->where('step_reference', $reference);
    }

    /**
     * The script run the record belongs to.
     *
     * @return BelongsTo<ScriptRun, $this>
     */
    public function scriptRun(): BelongsTo
    {
        return $this->belongsTo(ScriptRun::class, 'script_run_id');
    }
}
