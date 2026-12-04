<?php

declare(strict_types=1);

namespace App\Scripts\Rehearsal;

use App\Access\Data\AccessPolicy;
use App\Scripts\Contracts\ScriptExecution;
use App\Scripts\Data\BooleanOperand;
use App\Scripts\Data\NamedCommand;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptTestReceipt;
use App\Scripts\ScriptExecution as ProductionExecution;
use App\States\Engine\Dtos\StepOutcome;

final class RecordedScriptExecution implements ScriptExecution
{
    /** @var list<string> */
    public private(set) array $commands = [];

    /** @var list<string> */
    public private(set) array $refused = [];

    /** @var list<ScriptTestReceipt> */
    public private(set) array $receipts = [];

    public function __construct(private readonly ScriptScenarioStep $step, private readonly AccessPolicy $access) {}

    public function run(NamedCommand $command): StepOutcome
    {
        $admitted = $this->access->decide(ProductionExecution::operationFor($command))->isAllowed;
        $response = $this->step->responseToCommand($command->key);
        $this->receipts[] = new ScriptTestReceipt($command->key, '{}', $admitted, $response);

        if (! $admitted) {
            $this->refused[] = $command->key;

            return StepOutcome::failed("The profile refuses {$command->key}.");
        }

        $this->commands[] = $command->key;
        if ($response === null) {
            return StepOutcome::uncertain("The scenario supplies no result for {$command->key}.");
        }

        if ($response) {
            return StepOutcome::completed('passed');
        }

        return StepOutcome::failed("The recorded command {$command->key} failed.");
    }

    public function check(BooleanOperand $condition): StepOutcome
    {
        $key = "{$condition->object}.{$condition->member}";
        $response = $this->step->responseToRead($key);
        if ($response === null) {
            return StepOutcome::uncertain("The scenario supplies no value for {$key}.");
        }

        if ($response !== $condition->isNegated) {
            return StepOutcome::completed('passed');
        }

        return StepOutcome::failed("{$key} did not pass.");
    }

    public function branch(BooleanOperand $condition): StepOutcome
    {
        $key = "{$condition->object}.{$condition->member}";
        $response = $this->step->responseToRead($key);
        if ($response === null) {
            return StepOutcome::uncertain("The scenario supplies no value for {$key}.");
        }

        return StepOutcome::completed($response !== $condition->isNegated ? 'true' : 'false');
    }

    public function yieldToActor(string $guidance): StepOutcome
    {
        return StepOutcome::completed('returned', $guidance);
    }

    public function recordEvidence(string $text): StepOutcome
    {
        return StepOutcome::completed('passed', $text);
    }
}
