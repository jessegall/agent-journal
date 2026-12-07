<?php

declare(strict_types=1);

namespace Domain\Scripts\Models;

use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\JournalModel;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Resources\ScriptTestStepResource;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $run_id
 * @property int $ordinal
 * @property ScriptTestResult $result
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
