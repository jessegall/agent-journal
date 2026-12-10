<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\States\Engine\Dtos\StepOutcome;
use Domain\Scripts\Contracts\ScriptExecution;
use Domain\Scripts\Data\BooleanOperand;
use Domain\Scripts\Data\NamedCommand;
use Domain\Scripts\Data\ScriptCondition;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptTestReceipt;
use Domain\Scripts\Dtos\ObjectRead;
use Domain\Scripts\Support\ScriptExecution as ProductionExecution;

/**
 * @deprecated
 */
final class RecordedScriptExecution implements ScriptExecution
{
    /**
     * @var list<string>
     */
    public private(set) array $commands = [];

    /**
     * @var list<string>
     */
    public private(set) array $refused = [];

    /**
     * @var list<ScriptTestReceipt>
     */
    public private(set) array $receipts = [];

    public function __construct(private readonly ScriptScenarioStep $step, private readonly AccessPolicy $access) {}

    public function run(NamedCommand $command): StepOutcome
    {
        $operation = ProductionExecution::operationFor($command);
        $admitted = $this->access->decide($operation)->isAllowed;
        $response = $this->step->responseToCommand($command->key);
        $this->receipts[] = new ScriptTestReceipt($command->key, '{}', $admitted, $response);

        if (! $admitted) {
            $this->refused[] = $command->key;

            return StepOutcome::failed("The profile refuses {$command->key}.");
        }

        return $this->recordAdmittedCommand($command, $response);
    }

    public function requireCondition(ScriptCondition $condition): StepOutcome
    {
        return $condition->requirementOutcome($this->read(...));
    }

    public function branch(ScriptCondition $condition): StepOutcome
    {
        return $condition->branch($this->read(...));
    }

    private function read(BooleanOperand $condition): ObjectRead
    {
        $key = "{$condition->object}.{$condition->member}";
        $response = $this->step->readResponse($key);

        if ($response === null) {
            return ObjectRead::uncertain("The scenario supplies no value for {$key}.");
        }

        return ObjectRead::value($response);
    }

    public function yieldToActor(string $guidance): StepOutcome
    {
        return StepOutcome::completed('returned', $guidance);
    }

    private function recordAdmittedCommand(NamedCommand $command, bool|null $response = null): StepOutcome
    {
        $this->commands[] = $command->key;

        if ($response === null) {
            return StepOutcome::uncertain("The scenario supplies no result for {$command->key}.");
        }

        if ($response) {
            return StepOutcome::completed('passed');
        }

        return StepOutcome::failed("The recorded command {$command->key} failed.");
    }
}
