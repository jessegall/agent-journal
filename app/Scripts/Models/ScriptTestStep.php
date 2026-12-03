<?php

declare(strict_types=1);

namespace App\Scripts\Models;

use App\Scripts\Data\ScriptTestAnswer;
use App\Support\Eloquent\JournalModel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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

    // ----------[ Queries ]----------

    /** @return list<ScriptTestAnswer> */
    public static function answersFor(ScriptTestRun $run, int $limit): array
    {
        return self::query()->ofRun($run)->orderBy('ordinal')->limit($limit)->get()
            ->map(fn (self $step) => $step->answer)->all();
    }

    // ----------[ Scopes ]----------

    /** @param Builder<self> $query */
    #[Scope]
    protected function ofRun(Builder $query, ScriptTestRun $run): void
    {
        $query->where('run_id', $run->id);
    }
}
