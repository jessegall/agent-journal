<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\DispatchOperand;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Data\ScriptHandler;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Exceptions\ScriptSyntaxError;

/**
 * @deprecated
 */
final class ScriptGraph
{
    private const int EXECUTION_BUDGET = 900;

    /**
     * @var array<string, Instruction>
     */
    private array $instructions = [];

    /**
     * @var array<string, int>
     */
    private array $seconds = [];

    /**
     * @var array<string, int>
     */
    private array $dispatchCounts = [];

    /**
     * @var array<string, mixed>
     */
    private array $definitions = [];

    /**
     * @param  list<string>  $ports
     */
    public function add(Instruction $instruction, array $ports): string
    {
        $this->assertPorts($instruction, $ports);

        $seconds = $this->secondsWithinBudget($instruction);

        $dispatches = $this->dispatchesWithinBudget($instruction);

        $id = 'line-'.$instruction->source->line;
        $this->instructions[$id] = $instruction;
        $this->seconds[$id] = $seconds;
        $this->dispatchCounts[$id] = $dispatches;

        return $id;
    }

    public function remember(string $key, mixed $definition): void
    {
        $this->definitions[$key] = $definition;
    }

    public function addTerminal(string $terminal): void
    {
        $this->seconds[$terminal] = 0;
        $this->dispatchCounts[$terminal] = 0;
    }

    /**
     * @param  array<string, ScriptHandler>  $handlers  by trigger
     */
    public function compiled(array $handlers, string $sourceDigest): CompiledScript
    {
        ksort($this->definitions);
        $digest = hash('sha256', json_encode($this->definitions, JSON_THROW_ON_ERROR));

        return CompiledScript::from([
            'sourceDigest' => $sourceDigest,
            'handlers' => $handlers,
            'instructions' => $this->instructions,
            'definitionDigest' => $digest,
        ]);
    }

    private function remainingSeconds(string $successor): int
    {
        return $this->seconds[$successor];
    }

    /** @param list<string> $ports */
    private function assertPorts(Instruction $instruction, array $ports): void
    {
        $actual = array_keys($instruction->successors);

        if ($this->hasMismatchedPorts($ports, $actual)) {
            throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $instruction->source, 'Invalid flow ports.');
        }
    }

    private function secondsWithinBudget(Instruction $instruction): int
    {
        $successors = array_values($instruction->successors);
        $times = array_map($this->remainingSeconds(...), $successors);

        $seconds = $instruction->seconds() + max([0, ...$times]);

        if ($seconds > self::EXECUTION_BUDGET) {
            throw ScriptSyntaxError::at(
                DiagnosticCode::ExecutionBudget,
                $instruction->source,
                'This branch exceeds the 900-second execution budget.',
            );
        }

        return $seconds;
    }

    private function dispatchesWithinBudget(Instruction $instruction): int
    {
        $counts = array_map(fn (string $successor): int => $this->dispatchCounts[$successor], $instruction->successors);
        $branchCounts = array_values($counts);
        $dispatches = ($instruction->operand instanceof DispatchOperand ? 1 : 0) + max([0, ...$branchCounts]);

        if ($dispatches > ScriptMomentExecution::DISPATCH_LIMIT) {
            throw ScriptSyntaxError::at(DiagnosticCode::ExecutionBudget, $instruction->source, 'Too many dispatches.');
        }

        return $dispatches;
    }

    /**
     * @param  array<array-key, mixed>  $ports
     * @param  array<array-key, mixed>  $actual
     */
    private function hasMismatchedPorts(array $ports, array $actual): bool
    {
        return array_diff($ports, $actual) !== [] || array_diff($actual, $ports) !== [];
    }
}
