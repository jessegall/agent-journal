<?php

declare(strict_types=1);

namespace App\Scripts\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Resources\ScriptTestStepResource;
use App\Support\Eloquent\JournalModel;

/**
 * @property string $id
 * @property string $run_id
 * @property int $ordinal
 * @property ScriptTestResult $result
 */
final class ScriptTestStep extends JournalModel implements ReadableModel
{
    use BoundedReads;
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

    // ----------[ Transformers ]----------

    public function asResource(): ScriptTestStepResource
    {
        return ScriptTestStepResource::from($this);
    }
}
