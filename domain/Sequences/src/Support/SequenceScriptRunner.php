<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use App\Bus\Child;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandAdmission;
use App\Scripts\Contracts\ScriptCompilation;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Models\ScriptTemplate;
use App\Scripts\Rehearsal\ScriptTrace;
use App\Scripts\ScriptMomentExecution;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Data\SequenceStepScriptPair;
use Domain\Sequences\Events\SequenceStepReached;
use Domain\Sequences\Exceptions\SequenceRunInvalid;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Models\SequenceRun;
use Generator;
use Illuminate\Support\Collection;

final readonly class SequenceScriptRunner
{
    public function __construct(
        private ScriptCompilation $compiler,
        private ScriptMomentExecution $execution,
        private CommandAdmission $admission,
    ) {}

    /**
     * @param Collection<int, ScriptTemplate> $available
     * @return list<SequenceStepScriptPair>
     */
    public function snapshot(Sequence $sequence, Collection $available): array
    {
        $steps = $sequence->stepList();
        $templates = $available->mapWithKeys(fn (ScriptTemplate $template) => [$template->id => $template->script_source]);
        $sources = $templates->all();

        return array_map(fn (SequenceStepData $step) => SequenceStepScriptPair::from([
            'condition' => $this->script($step->conditionScript, $sources),
            'action' => $this->script($step->actionScript, $sources),
        ]), $steps);
    }

    /** @param array<string, ScriptSource> $scripts */
    private function script(string|null $id, array $scripts): ScriptSource|null
    {
        if ($id === null) {
            return null;
        }

        return $scripts[$id] ?? throw SequenceRunInvalid::script();
    }

    /** @return Generator<int, Command<mixed>, mixed, void> */
    public function runCurrentStep(SequenceRun $run): Generator
    {
        while ($run->status->needsWork()) {
            $scripts = $run->current_step_scripts;
            $event = new SequenceStepReached($run->id, $run->owningActor(), $run->current_step);

            if ($scripts->condition !== null && ! $this->passes($scripts->condition, $event)) {
                $run->advance();

                continue;
            }

            if ($scripts->action !== null) {
                $script = $this->compiler->compile($scripts->action);

                foreach ($this->dispatches($script, $event, new ScriptTrace()) as $command) {
                    if ($this->admission->admits($command::class)->isAllowed) {
                        yield from Child::run($command);
                    }
                }
            }

            return;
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
