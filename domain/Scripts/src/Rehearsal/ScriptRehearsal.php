<?php

declare(strict_types=1);

namespace Domain\Scripts\Rehearsal;

use App\Bus\Contracts\Command;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptTestReceipt;
use Domain\Scripts\Dtos\RehearsedEffectList;
use App\Domains\ScriptCatalogue;
use Domain\Scripts\Support\ScriptMomentExecution;

final readonly class ScriptRehearsal
{
    public function __construct(private ScriptMomentExecution $moments) {}

    /** @param list<class-string<Command<mixed>>> $admittedCommands */
    public function effects(
        CompiledScript $compiled,
        string $trigger,
        object $input,
        array $admittedCommands,
        ScriptScenarioStep $step,
        ScriptTrace $trace,
    ): RehearsedEffectList {
        $run = $this->moments->dispatches($compiled, $trigger, $input, $trace);

        return $this->rehearseCommands($run, $admittedCommands, $step);
    }

    /**
     * @param  \Generator<int, Command<mixed>, mixed, string|null>  $run
     * @param  list<class-string<Command<mixed>>>  $admittedCommands
     */
    private function rehearseCommands(
        \Generator $run,
        array $admittedCommands,
        ScriptScenarioStep $step,
    ): RehearsedEffectList {
        $allowed = [];
        $refused = [];
        $receipts = [];

        foreach ($run as $command) {
            $key = ScriptCatalogue::nameOf($command::class);
            $admitted = in_array($command::class, $admittedCommands, true);
            $arguments = json_encode((object) get_object_vars($command), JSON_THROW_ON_ERROR);
            $receipts[] = new ScriptTestReceipt($key, $arguments, $admitted, $step->responseToCommand($key));

            if ($admitted) {
                $allowed[] = $key;
            } else {
                $refused[] = $key;
            }
        }

        return new RehearsedEffectList($allowed, $refused, $receipts, $run->getReturn());
    }
}
