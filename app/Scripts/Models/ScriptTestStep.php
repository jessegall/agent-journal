<?php

declare(strict_types=1);

namespace App\Scripts\Models;

use App\Scripts\Data\ScriptTestAnswer;
use App\Scripts\Resources\ScriptTestStepResource;
use App\Support\Eloquent\JournalModel;

/**
 * @property string $id
 * @property string $run_id
 * @property int $ordinal
 * @property ScriptTestAnswer $answer
 */
final class ScriptTestStep extends JournalModel
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['ordinal' => 'integer', 'answer' => ScriptTestAnswer::class];
    }

    // ----------[ Constructors ]----------

    public static function record(ScriptTestRun $run, ScriptTestAnswer $answer): void
    {
        $step = new self();
        $step->run_id = $run->id;
        $step->ordinal = $answer->ordinal;
        $step->answer = $answer;
        $step->saveAndAssert();
    }

    // ----------[ Transformers ]----------

    public function asResource(): ScriptTestStepResource
    {
        return ScriptTestStepResource::from($this);
    }
}
