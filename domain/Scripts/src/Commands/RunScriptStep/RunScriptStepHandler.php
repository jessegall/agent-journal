<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RunScriptStep;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Scripts\Data\RunScriptStepData;
use Domain\Scripts\Jobs\RunScriptBlock;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRunStep;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Runs\StoreChange;
use Generator;
use PhpOption\Option;

#[Handles(RunScriptStepCommand::class)]
final readonly class RunScriptStepHandler extends CommandHandler
{
    /**
     * Takes the step: changes its store, writes it down with the reads, and queues its command and the rest of the run.
     *
     * @param  RunScriptStepCommand  $command
     * @param  Script  $script
     * @param  Option<Script>  $storeScript
     * @param  Option<Actor>  $storeActor
     * @param  Option<ScriptStoreValue>  $storeValue
     * @param  RunScriptStepData  $data
     * @return Generator<int, RunScriptDispatch|RunScriptBlock, mixed, ScriptRunStep>
     */
    public function handle(
        RunScriptStepCommand $command,
        Script $script,
        Option $storeScript,
        Option $storeActor,
        Option $storeValue,
        RunScriptStepData $data,
    ): Generator {
        foreach ($command->storeChange as $change) {
            self::keep($change, $storeScript, $storeActor, $storeValue);
        }

        $step = $script->getRun($command->runId)->takeStep($data);

        foreach ($command->effect as $effect) {
            yield new RunScriptDispatch($effect);
        }

        yield new RunScriptBlock($command->scriptId, $command->runId);

        return $step;
    }

    /**
     * Gives the store the value the step sets, counted on from what it holds now, or clears it.
     *
     * @param  StoreChange  $change
     * @param  Option<Script>  $storeScript
     * @param  Option<Actor>  $storeActor
     * @param  Option<ScriptStoreValue>  $storeValue
     * @return void
     */
    private static function keep(StoreChange $change, Option $storeScript, Option $storeActor, Option $storeValue): void
    {
        $current = $storeValue->map(static fn (ScriptStoreValue $found): mixed => $found->value->value);
        $data = $change->dataAfter($current);

        foreach ($storeValue as $found) {
            if ($change->isClear) {
                $found->delete();

                return;
            }

            $found->updateWith($data);

            return;
        }

        if ($change->isClear) {
            return;
        }

        ScriptStoreValue::create($storeScript, $storeActor, $data);
    }
}
