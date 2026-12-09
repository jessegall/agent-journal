<?php

declare(strict_types=1);

namespace Domain\Sequences\Concerns;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Support\Rehearsal\ScriptTrace;
use Domain\Scripts\Support\ScriptMomentExecution;
use Domain\Sequences\Data\SequenceStepScriptPair;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Exceptions\SequenceRunInvalid;
use Domain\Sequences\Models\SequenceRun;
use Generator;
use PhpOption\Option;

/**
 * Runs the scripts of a sequence run's current step: a step whose condition does not hold is passed, and the step's
 * action gives the commands the handler yields. The class using it takes a ScriptCompilation named compiler, a
 * ScriptMomentExecution named execution and a CommandAdmission named admission.
 */
trait RunsSequenceSteps
{
    /**
     * @return Generator<int, Command<mixed>, mixed, void>
     */
    private function runCurrentStep(SequenceRun $run): Generator
    {
        while ($run->status->needsWork()) {
            $stepScripts = $run->current_step_scripts;
            $event = new SequenceStepReached($run->id, $run->owningActor(), $run->current_step);

            if ($this->isSkipped($stepScripts, $event)) {
                $run->advance();

                continue;
            }

            yield from $this->runAction($stepScripts, $event);

            return;
        }
    }

    /**
     * Whether the step has a condition its scripts say does not hold now, so the run moves past it.
     *
     * @param  Option<SequenceStepScriptPair>  $scripts
     */
    private function isSkipped(Option $scripts, SequenceStepReached $event): bool
    {
        $condition = $scripts->flatMap($this->conditionOf(...));

        return $condition->isDefined() && ! $this->passes($condition->get(), $event);
    }

    /**
     * @return Option<ScriptSource>
     */
    private function conditionOf(SequenceStepScriptPair $scripts): Option
    {
        return Option::fromValue($scripts->condition);
    }

    /**
     * @return Option<ScriptSource>
     */
    private function actionOf(SequenceStepScriptPair $scripts): Option
    {
        return Option::fromValue($scripts->action);
    }

    /**
     * @param  Option<SequenceStepScriptPair>  $scripts
     * @return Generator<int, Command<mixed>, mixed, void>
     */
    private function runAction(Option $scripts, SequenceStepReached $event): Generator
    {
        $action = $scripts->flatMap($this->actionOf(...));

        if ($action->isEmpty()) {
            return;
        }

        $script = $this->compiler->compile($action->get());

        foreach ($this->dispatches($script, $event, new ScriptTrace()) as $command) {
            if ($this->isAdmitted($command)) {
                yield from $this->child($command);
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

    /**
     * @return Generator<int, Command<mixed>, mixed, string|null>
     */
    private function dispatches(CompiledScript $script, SequenceStepReached $event, ScriptTrace $trace): Generator
    {
        $trigger = $this->execution->eventTrigger($script, $event);

        if ($trigger === null) {
            throw SequenceRunInvalid::scriptTrigger();
        }

        return yield from $this->execution->dispatches($script, $trigger, $event, $trace);
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function isAdmitted(Command $command): bool
    {
        return $this->admission->admits($command::class)->isAllowed;
    }
}
