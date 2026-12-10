<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Resources\ScriptTestStepResource;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $run_id
 * @property int $ordinal
 * @property ScriptTestResult $result
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read ScriptTestRun $run
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ScriptTestStep extends JournalModel
{
    use Linkable;

    protected function casts(): array
    {
        return [
            'ordinal' => 'integer',
            'result' => ScriptTestResult::class,
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(ScriptTestRun $run, ScriptTestResult $result): self
    {
        $step = new self();
        $step->run_id = $run->id;
        $step->ordinal = $result->ordinal;
        $step->result = $result;
        $step->saveAndAssert();

        return $step;
    }

    // ----------[ Getters ]----------

    public function asResource(): ScriptTestStepResource
    {
        return ScriptTestStepResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The run the record belongs to.
     *
     * @return BelongsTo<ScriptTestRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ScriptTestRun::class, 'run_id');
    }
}
