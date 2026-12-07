<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptHandler;
use Domain\Scripts\Data\ScriptStageEffect;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Enums\ScriptEffectType;
use Domain\Scripts\Support\ScriptKeywordRegistry;

final readonly class ScriptStopRehearsal
{
    private const int STEP_LIMIT = 100;

    public function __construct(private ScriptKeywordRegistry $keywords) {}

    public function prepare(CompiledScript $script, RecordedScriptExecution $execution, ScriptTrace $trace): StepOutcome
    {
        $passed = StepOutcome::completed('passed');
        $handler = $script->handlers['STOP'] ?? null;

        if ($handler === null) {
            return $passed;
        }

        return $this->rehearse($script, $handler, $execution, $trace, $passed);
    }

    private function rehearse(
        CompiledScript $script,
        ScriptHandler $handler,
        RecordedScriptExecution $execution,
        ScriptTrace $trace,
        StepOutcome $passed,
    ): StepOutcome {
        $next = $handler->entry;
        $trace->start('STOP', $next);
        $outcome = $passed;
        $context = new RunContext($execution);

        for ($count = 0; $count < self::STEP_LIMIT; $count++) {
            if ($next === $handler->policy->fallthrough) {
                return $passed;
            }

            $instruction = $script->instructions[$next] ?? null;

            if ($instruction === null) {
                return $outcome;
            }

            $outcome = $this->keywords->statementFor($instruction->keyword)->execute($instruction, $context);
            $operand = $instruction->operand;

            if ($outcome->port === 'returned' && $outcome->evidence !== null) {
                $trace->guidance($next, $instruction, $outcome->evidence);
            } elseif ($operand instanceof NamedCommand) {
                $effect = new ScriptStageEffect(ScriptEffectType::Command, $operand->key);
                $trace->take($next, $instruction, $outcome->port, [$effect]);
            } else {
                $trace->take($next, $instruction, $outcome->port);
            }

            if ($outcome->status->isUnresolved()) {
                return $outcome;
            }

            $next = $instruction->successors[(string) $outcome->port];
        }

        return StepOutcome::uncertain('The rehearsal reached its step limit.');
    }
}
