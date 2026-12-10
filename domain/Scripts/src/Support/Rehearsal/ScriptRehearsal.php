<?php

declare(strict_types=1);

namespace Domain\Scripts\Support\Rehearsal;

use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Domains\ScriptCatalogue;
use App\Deprecated\Support\CommandRegistry;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptTestReceipt;
use Domain\Scripts\Dtos\RehearsedEffectList;
use Domain\Scripts\Support\ScriptMomentExecution;

/**
 * @deprecated
 */
final readonly class ScriptRehearsal
{
    public function __construct(private ScriptMomentExecution $moments, private CommandRegistry $commands) {}

    public function effects(
        CompiledScript $compiled,
        string $trigger,
        object $input,
        SessionAuthorization $authorization,
        ScriptScenarioStep $step,
        ScriptTrace $trace,
    ): RehearsedEffectList {
        $run = $this->moments->dispatches($compiled, $trigger, $input, $trace);

        return $this->rehearseCommands($run, $authorization, $step);
    }

    /**
     * @param  \Generator<int, Command<mixed>, mixed, string|null>  $run
     */
    private function rehearseCommands(
        \Generator $run,
        SessionAuthorization $authorization,
        ScriptScenarioStep $step,
    ): RehearsedEffectList {
        $allowed = [];
        $refused = [];
        $receipts = [];

        foreach ($run as $command) {
            $key = ScriptCatalogue::nameOf($command::class);
            $admitted = $this->commands->has($command::class);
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
