<?php

declare(strict_types=1);

namespace App\Scripts\Rehearsal;

use App\Scripts\Data\CompiledScript;
use App\Scripts\Dtos\RunContext;
use App\Scripts\ScriptKeywordRegistry;
use App\States\Engine\Dtos\StepOutcome;

final readonly class ScriptStopRehearsal
{
    private const int STEP_LIMIT = 100;

    public function __construct(private ScriptKeywordRegistry $keywords) {}

    public function prepare(CompiledScript $script, RecordedScriptExecution $execution): StepOutcome
    {
        $handler = $script->handlers['STOP'] ?? null;
        if ($handler === null) {
            return StepOutcome::completed('passed');
        }

        $next = $handler->entry;
        $outcome = StepOutcome::completed('passed');
        $context = new RunContext($execution);

        for ($count = 0; $count < self::STEP_LIMIT; $count++) {
            if ($next === $handler->policy->fallthrough) {
                return StepOutcome::completed('passed');
            }

            $instruction = $script->instructions[$next] ?? null;
            if ($instruction === null) {
                return $outcome;
            }

            $outcome = $this->keywords->statementFor($instruction->keyword)->execute($instruction, $context);
            if ($outcome->status->isUnresolved()) {
                return $outcome;
            }

            $next = $instruction->successors[(string) $outcome->port];
        }

        return StepOutcome::uncertain('The rehearsal reached its step limit.');
    }
}
