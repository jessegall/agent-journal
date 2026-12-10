<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptHandler;
use Domain\Scripts\Data\ScriptOperand;
use Domain\Scripts\Data\ScriptStageEffect;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Enums\ScriptEffectType;
use Domain\Scripts\Support\ScriptKeywordRegistry;

/**
 * @deprecated
 */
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
            if ($this->hasReachedScriptEnd($next, $handler)) {
                return $passed;
            }

            $instruction = $script->instructions[$next] ?? null;

            if ($instruction === null) {
                return $outcome;
            }

            $outcome = $this->keywords->statementFor($instruction->keyword)->execute($instruction, $context);
            $operand = $instruction->operand;

            if ($this->hasReturnedEvidence($outcome)) {
                $trace->guidance($next, $instruction, $outcome->evidence);
            } elseif ($this->isNamedCommand($operand)) {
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

    private function hasReachedScriptEnd(string $next, ScriptHandler $handler): bool
    {
        return $next === $handler->policy->fallthrough;
    }

    private function hasReturnedEvidence(StepOutcome $outcome): bool
    {
        return $outcome->port === 'returned' && $outcome->evidence !== null;
    }

    /** @phpstan-assert-if-true NamedCommand $operand */
    private function isNamedCommand(ScriptOperand $operand): bool
    {
        return $operand instanceof NamedCommand;
    }
}
