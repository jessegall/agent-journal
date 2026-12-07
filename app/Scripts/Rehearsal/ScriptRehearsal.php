<?php

declare(strict_types=1);

namespace App\Scripts\Rehearsal;

use App\Bus\Contracts\Command;
use App\Profiles\Data\ProfileAuthorization;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptTestReceipt;
use App\Scripts\Dtos\RehearsedEffectList;
use App\Scripts\ScriptCatalogue;
use App\Scripts\ScriptMomentExecution;
use App\Support\CommandRegistry;

final readonly class ScriptRehearsal
{
    public function __construct(private ScriptMomentExecution $moments, private CommandRegistry $commands) {}

    public function effects(
        CompiledScript $compiled,
        string $trigger,
        object $input,
        ProfileAuthorization $authorization,
        ScriptScenarioStep $step,
        ScriptTrace $trace,
    ): RehearsedEffectList {
        $run = $this->moments->dispatches($compiled, $trigger, $input, $trace);

        return $this->rehearseCommands($run, $authorization, $step);
    }

    /** @param \Generator<int, Command<mixed>, mixed, string|null> $run */
    private function rehearseCommands(
        \Generator $run,
        ProfileAuthorization $authorization,
        ScriptScenarioStep $step,
    ): RehearsedEffectList {
        $allowed = [];
        $refused = [];
        $receipts = [];

        foreach ($run as $command) {
            $key = ScriptCatalogue::nameOf($command::class);
            $grant = $this->commands->applicationAuthorizeOf($command::class);

            $admitted = $grant->isDefined() && $authorization->admits($command::class, $grant->get())->isAllowed;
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
