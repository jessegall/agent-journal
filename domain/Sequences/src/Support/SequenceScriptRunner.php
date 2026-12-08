<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use App\Bus\Concerns\InteractsWithBus;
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

final readonly class SequenceScriptRunner
{
    use InteractsWithBus;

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
     * @param  Option<SequenceStepScriptPair>  $stepScripts
     */
    private function isSkipped(Option $stepScripts, SequenceStepReached $event): bool
    {
        $condition = $stepScripts->flatMap(self::conditionOf(...));

        return $condition->isDefined() && ! $this->passes($condition->get(), $event);
    }

    /**
     * @return Option<ScriptSource>
     */
    private static function conditionOf(SequenceStepScriptPair $scripts): Option
    {
        return Option::fromValue($scripts->condition);
    }

    /**
     * @return Option<ScriptSource>
     */
    private static function actionOf(SequenceStepScriptPair $scripts): Option
    {
        return Option::fromValue($scripts->action);
    }

    /**
     * @param  Option<SequenceStepScriptPair>  $stepScripts
     * @return Generator<int, Command<mixed>, mixed, void>
     */
    private function runAction(Option $stepScripts, SequenceStepReached $event): Generator
    {
        $action = $stepScripts->flatMap(self::actionOf(...));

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

    /** @return Generator<int, Command<mixed>, mixed, string|null> */
    private function dispatches(CompiledScript $script, SequenceStepReached $event, ScriptTrace $trace): Generator
    {
        $trigger = $this->execution->eventTrigger($script, $event);

        if ($trigger === null) {
            throw SequenceRunInvalid::scriptTrigger();
        }

        return yield from $this->execution->dispatches($script, $trigger, $event, $trace);
    }

    /** @param Command<mixed> $command */
    private function isAdmitted(Command $command): bool
    {
        return $this->admission->admits($command::class)->isAllowed;
    }
}
