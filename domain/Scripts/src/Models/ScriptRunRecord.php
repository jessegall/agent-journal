<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Scripts\Data\CreateScriptRunRecordData;
use Domain\Scripts\Data\RunScriptStepData;
use Domain\Scripts\Data\ScriptValuesData;
use Domain\Scripts\Enums\ScriptRunEnding;
use Domain\Scripts\Events\ScriptRunCreated;
use Domain\Scripts\Events\ScriptRunFinished;
use Domain\Scripts\Events\ScriptRunUpdated;
use Domain\Scripts\Models\Concerns\Api\ScriptRunRecordRelationApi;
use Domain\Scripts\Resources\ScriptRunRecordResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * One run of one block of a script for an actor: the values it started with, the store values it read, its steps and
 * how it ended.
 *
 * @property string $id
 * @property string $script_id
 * @property string $revision_id
 * @property int $block
 * @property string $actor_id
 * @property string $actor_type
 * @property string $trigger
 * @property string $occurrence_key
 * @property ScriptValuesData $values
 * @property ScriptValuesData $reads
 * @property ScriptRunEnding $ending
 * @property Option<int> $line
 * @property Option<string> $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Script $root
 * @property-read Collection<int, ScriptRunStep> $steps
 * @property-read int|null $steps_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('script_runs')]
final class ScriptRunRecord extends ChildModel
{
    use ScriptRunRecordRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reads' => '{"values":[]}',
        'ending' => 'running',
    ];

    /**
     * {@inheritDoc}
     *
     * @column values \Domain\Scripts\Data\ScriptValuesData
     * @column reads \Domain\Scripts\Data\ScriptValuesData
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'values' => ScriptValuesData::class,
            'reads' => ScriptValuesData::class,
            'ending' => ScriptRunEnding::class,
            'line' => OptionCast::class,
            'reason' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A run of the revision's block for the actor; a run given its steps ran already and is finished.
     */
    public static function create(
        Script $script,
        ScriptRevision $revision,
        Actor $actor,
        CreateScriptRunRecordData $data,
    ): self {
        $run = new self();

        $run->fillFromData($data);

        unset($run->steps);

        $run->script_id = $script->id;
        $run->revision_id = $revision->id;
        $run->actor_id = $actor->getKey();

        $isFinished = $data->steps !== [];

        if ($isFinished) {
            $run->ending = ScriptRunEnding::Finished;
        }

        $run->save();

        foreach ($data->steps as $step) {
            $run->createStep($step);
        }

        $run->raise(new ScriptRunCreated($script->id, $run->id));

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Writes the step down and keeps the store values the run read up to it.
     */
    public function takeStep(RunScriptStepData $data): ScriptRunStep
    {
        $this->reads = $this->reads->besides($data->reads);

        $this->save();

        $this->raise(new ScriptRunUpdated($this->script_id, $this->id));

        return $this->createStep($data->step);
    }

    /**
     * Ends the run; a run that took no step leaves nothing behind.
     */
    public function finish(): void
    {
        $this->ending = ScriptRunEnding::Finished;

        $this->raise(new ScriptRunFinished($this->script_id, $this->id));

        if ($this->hasSteps()) {
            $this->save();

            return;
        }

        $this->delete();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScriptRunRecordResource
    {
        return ScriptRunRecordResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Script, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Script::class, 'script_id');
    }

    /**
     * The steps the run took, in their order.
     *
     * @return HasMany<ScriptRunStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ScriptRunStep::class, 'run_id');
    }
}
