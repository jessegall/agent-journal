<?php

declare(strict_types=1);

namespace Domain\Scripts\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptRegistry;
use Domain\Scripts\Commands\FinishScriptRun\FinishScriptRunCommand;
use Domain\Scripts\Commands\RunScriptStep\RunScriptStepCommand;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\RunScriptStepData;
use Domain\Scripts\Enums\ScriptRunEnding;
use Domain\Scripts\Exceptions\ScriptValidatorBroken;
use Domain\Scripts\Language\ScriptNameResolver;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRunRecord;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Runs\KeptValue;
use Domain\Scripts\Runs\StepAt;
use Domain\Scripts\Runs\StoreChange;
use Domain\Scripts\Runs\StoreEdit;
use Illuminate\Contracts\Queue\ShouldQueue;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Takes the next step of a run of a script, or finishes the run when it has none left. The block runs again from its
 * start with the values the run started with and the store values it read, so it takes the same path, and every step
 * the run took already is passed over.
 */
final readonly class RunScriptBlock implements BusMessage, ShouldQueue
{
    public function __construct(public string $scriptId, public string $runId) {}

    /**
     * Dispatches the run's next step, or its end.
     */
    public function handle(
        CommandBus $commands,
        ScriptRegistry $registry,
        ActorResolver $actors,
        ScriptRunner $runner,
    ): void {
        $runs = Script::query()->whereKey($this->scriptId)->option()->flatMap($this->runningOf(...));

        foreach ($runs as [$script, $run]) {
            $actor = $actors->actorOf($run->actor_id);

            $commands->dispatch($this->nextCommandOf($script, $run, $actor, $registry, $runner));
        }
    }

    /**
     * The script with its run, while the run is still going.
     *
     * @param  Script  $script
     * @return Option<array{Script, ScriptRunRecord}>
     */
    private function runningOf(Script $script): Option
    {
        if (! $script->hasRun($this->runId)) {
            return None::create();
        }

        $run = new Some($script->getRun($this->runId));

        return $run->filter(static fn (ScriptRunRecord $found): bool => $found->ending->is(ScriptRunEnding::Running))
            ->map(static fn (ScriptRunRecord $found): array => [
                $script,
                $found,
            ]);
    }

    /**
     * The command of the first step the run has not taken; the end of the run when it took every one.
     */
    private function nextCommandOf(
        Script $script,
        ScriptRunRecord $run,
        Actor $actor,
        ScriptRegistry $registry,
        ScriptRunner $runner,
    ): Command {
        $revision = $script->getRevision($run->revision_id);
        $compiled = $revision->compiled->getOrThrow(ScriptValidatorBroken::withoutCompiled());
        $kept = $this->keptValuesOf($compiled, $script, $actor);
        $liveReads = array_map(static fn (KeptValue $value): mixed => $value->value(), $kept);

        $reads = [
            ...$liveReads,
            ...$run->reads->values,
        ];

        $starts = array_map(static fn (KeptValue $value): mixed => $value->store->startValue(), $kept);

        $objects = [
            ...$reads,
            ...$run->values->values,
        ];

        $blocks = [
            $compiled->blocksOf($run->trigger)[$run->block],
        ];

        $names = ScriptNameResolver::ofRegistry($registry);
        $recipient = $registry->recipientOf($run->actor_type);
        $delivery = ScriptDelivery::later($run->occurrence_key)->forScript($script->name);
        $done = $run->countSteps();
        $current = $reads;
        $number = 0;

        foreach ($runner->run($blocks, $names, $objects, $recipient, $delivery, $starts) as $line => $given) {
            $number++;

            $read = self::readBefore($given, $current);
            $current = self::valuesAfter($given, $current, $starts);

            $isTaken = $number <= $done;

            if ($isTaken) {
                continue;
            }

            $step = new StepAt($number, $line, $given, $read);

            return $this->stepCommandOf(
                $script,
                $run,
                $actor,
                $step,
                $kept,
                $reads,
            );
        }

        return new FinishScriptRunCommand($script->id, $run->id);
    }

    /**
     * The command that takes the step, with what it does to a store and the command it gives.
     *
     * @param  Script  $script
     * @param  ScriptRunRecord  $run
     * @param  Actor  $actor
     * @param  StepAt  $step
     * @param  array<string, KeptValue>  $kept
     * @param  array<string, mixed>  $reads
     * @return RunScriptStepCommand
     */
    private function stepCommandOf(
        Script $script,
        ScriptRunRecord $run,
        Actor $actor,
        StepAt $step,
        array $kept,
        array $reads,
    ): RunScriptStepCommand {
        $data = RunScriptStepData::of($step, $reads);

        $effect = Option::fromValue($step->given)->filter(static fn (mixed $given): bool => $given instanceof Command);
        $storeEdit = $step->storeEdit();
        $storeKept = $storeEdit->map(static fn (StoreEdit $edit): KeptValue => $kept[$edit->storeName()]);
        $storeChange = $storeEdit->map(static fn (StoreEdit $edit): StoreChange => $edit->changeOf($kept[$edit->storeName()], $step->read));
        $storeScriptId = $storeKept->flatMap(static fn (KeptValue $value): Option => $value->scriptIdOf($script->id));
        $storeActorId = $storeKept->flatMap(static fn (KeptValue $value): Option => $value->actorIdOf($actor));
        $storeValueId = $storeKept->flatMap(static fn (KeptValue $value): Option => $value->storeValueId());

        return new RunScriptStepCommand(
            $script->id,
            $run->id,
            $storeScriptId,
            $storeActorId,
            $storeValueId,
            $effect,
            $storeChange,
            $data,
        );
    }

    /**
     * The stores of the script with the values they keep for the actor now, by the name the script calls them.
     *
     * @param  CompiledScriptData  $compiled
     * @param  Script  $script
     * @param  Actor  $actor
     * @return array<string, KeptValue>
     */
    private function keptValuesOf(CompiledScriptData $compiled, Script $script, Actor $actor): array
    {
        $kept = [];

        foreach ($compiled->stores as $store) {
            $actorId = $store->actorIdFor($actor);
            $scriptId = $store->scriptIdFor($script->id);
            $storeValue = ScriptStoreValue::query()->of($scriptId, $actorId, $store->name)->option();

            $kept[$store->nameInScript()] = new KeptValue($store, $storeValue);
        }

        return $kept;
    }

    /**
     * The value the store a step changes held before it; none for a step that changes no store.
     *
     * @param  mixed  $given
     * @param  array<string, mixed>  $current
     * @return mixed
     */
    private static function readBefore(mixed $given, array $current): mixed
    {
        if ($given instanceof StoreEdit) {
            return $current[$given->storeName()] ?? null;
        }

        return null;
    }

    /**
     * The store values after the step: a set store holds its new value, a cleared one its first.
     *
     * @param  mixed  $given
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $starts
     * @return array<string, mixed>
     */
    private static function valuesAfter(mixed $given, array $current, array $starts): array
    {
        if ($given instanceof StoreEdit) {
            return $given->valuesAfter($current, $starts);
        }

        return $current;
    }
}
