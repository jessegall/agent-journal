<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use App\Bus\Child;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Scripts\Contracts\ScriptCompilation;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Rehearsal\ScriptTrace;
use App\Scripts\ScriptMomentExecution;
use Domain\Sequences\Data\SequenceStepScriptPair;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Exceptions\SequenceRunInvalid;
use Domain\Sequences\Models\SequenceRun;
use Generator;

final readonly class SequenceScriptRunner
{
    public function __construct(
        private ScriptCompilation $compiler,
        private ScriptMomentExecution $execution,
        private CommandAdmission $admission,
    ) {}

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function runCurrentStep(SequenceRun $run): Generator
    {
        while ($run->status->needsWork()) {
            $stepScripts = $run->current_step_scripts;

            if ($stepScripts->isEmpty()) {
                return;
            }

            $scripts = $stepScripts->get();
            $event = new SequenceStepReached($run->id, $run->owningActor(), $run->current_step);

            if ($scripts->condition !== null && ! $this->passes($scripts->condition, $event)) {
                $run->advance();

                continue;
            }

            yield from $this->runAction($scripts, $event);

            return;
        }
    }

    /** @return Generator<int, Command<mixed>, mixed, void> */
    private function runAction(SequenceStepScriptPair $scripts, SequenceStepReached $event): Generator
    {
        if ($scripts->action === null) {
            return;
        }

        $script = $this->compiler->compile($scripts->action);

        foreach ($this->dispatches($script, $event, new ScriptTrace()) as $command) {
            if ($this->admission->admits($command::class)->isAllowed) {
                yield from Child::run($command);
            }
        }
    }

    private function passes(ScriptSource $source, SequenceStepReached $event): bool
    {
        $script = $this->compiler->compile($source);
        $trace = new ScriptTrace();

        foreach ($this->dispatches($script, $event, $trace) as $command) {
            throw SequenceRunInvalid::conditionDispatches();
        }

        $ports = array_column($trace->steps, 'port');

        return in_array('passed', $ports, true) && ! in_array('failure', $ports, true);
    }

    /** @return Generator<int, Command<mixed>, mixed, string|null> */
    private function dispatches(CompiledScript $script, SequenceStepReached $event, ScriptTrace $trace): Generator
    {
        $trigger = $this->execution->eventTrigger($script, $event);

        if ($trigger === null) {
            throw SequenceRunInvalid::scriptTrigger();
        }

        return yield from $this->execution->dispatches($script, $trigger, $event, $trace);
    }
}
