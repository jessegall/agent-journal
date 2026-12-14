<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Engine\Domains\ChildModel;
use Carbon\CarbonImmutable;
use Domain\Scripts\Data\ScriptRunStepData;
use Domain\Scripts\Events\ScriptRunStepCreated;
use Domain\Scripts\Resources\ScriptRunStepResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * One step of a run of a script: its number in the run, its line, what it did and when.
 *
 * @property string $id
 * @property string $run_id
 * @property int $number
 * @property int $line
 * @property string $action
 * @property CarbonImmutable $done_at
 * @property-read ScriptRunRecord $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('script_run_steps')]
final class ScriptRunStep extends ChildModel
{
    public $timestamps = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'done_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The step of the run, done now.
     */
    public static function create(ScriptRunRecord $run, ScriptRunStepData $data): self
    {
        $step = new self();

        $step->fillFromData($data);

        $step->run_id = $run->id;
        $step->done_at = now()->toImmutable();

        $step->save();

        $step->raise(new ScriptRunStepCreated($run->script_id, $run->id));

        return $step;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScriptRunStepResource
    {
        return ScriptRunStepResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ScriptRunRecord, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ScriptRunRecord::class, 'run_id');
    }
}
