<?php

declare(strict_types=1);

namespace Domain\Scripts\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\HookCall;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\RegisteredScope;
use App\Engine\Scripting\RegisteredTrigger;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptRegistry;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\CommandRequestReceiver;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Scripts\Commands\CreateScriptRunRecord\CreateScriptRunRecordCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\ScriptRunStepData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Dtos\ActorPayload;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Domain\Scripts\Language\ScriptNameResolver;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Runs\CachedBlock;
use Domain\Scripts\Runs\CompiledScriptCache;
use Domain\Scripts\Runs\KeptValue;
use Domain\Scripts\Runs\ScriptRunStart;
use Domain\Scripts\Runs\StoreClear;
use Domain\Scripts\Runs\StoreWrite;
use Generator;
use Override;
use PhpOption\Option;
use Throwable;

/**
 * The root state of every agent: it runs every saved script's handlers for the agent's hooks and the journal's
 * events.
 */
#[State(Contracts\Actor::class, 'scripts.root', isRoot: true)]
final class ScriptsRootState extends ActorState implements AnyEventReceiver, CommandRequestReceiver
{
    /**
     * The texts a script sent at a stop this turn, each sent once.
     *
     * @var list<string>
     */
    public array $sentAtStop = [];

    public function __construct(
        private readonly ScriptRunner $runner,
        private readonly ActorResolver $actors,
        private readonly ScriptRegistry $registry,
        private readonly CompiledScriptCache $compiledScripts,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Runs the scripts that handle the hook when a session starts.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): iterable
    {
        return $this->runHook(HookType::SessionStarted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a prompt is submitted.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): iterable
    {
        $this->sentAtStop = [];

        return $this->runHook(HookType::PromptSubmitted, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool is requested.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        return $this->runHook(HookType::ToolRequested, $call);
    }

    /**
     * Runs the scripts that handle the hook when a tool finishes.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        return $this->runHook(HookType::ToolFinished, $call);
    }

    /**
     * Runs the scripts that handle the hook when a stop is requested.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        $lines = [];

        foreach ($this->runHook(HookType::StopRequested, $call) as $given) {
            if ($given instanceof ContextLine) {
                $lines[] = $given->text;

                continue;
            }

            yield $given;
        }

        yield from $this->refusalOf($lines);
    }

    /**
     * Runs the scripts that handle the hook when a session ends.
     *
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    #[Hook(HookType::SessionEnded)]
    public function onSessionEnded(HookCall $call): iterable
    {
        $occurrenceKey = HookType::SessionEnded->value.':'.hash('sha256', serialize($call));

        return $this->runScripts(HookType::SessionEnded, $call, ScriptDelivery::later($occurrenceKey));
    }

    // ----------[ Events ]----------

    /**
     * Runs the scripts that wait for the command before it runs; a DENY refuses it, and so does a block that fails, as
     * a guard that breaks must not let the command through.
     *
     * @param  Command  $command
     * @return iterable<mixed>
     */
    #[Override]
    public function onCommandRequested(Command $command): iterable
    {
        if (! $this->isWaitedFor($command::class)) {
            return;
        }

        try {
            yield from $this->runScripts($command::class, $command, ScriptDelivery::inReply());
        } catch (Throwable $failure) {
            report($failure);

            yield StateResponse::deny(__('scripts.states.scripts_root_state.broken_guard', ['reason' => $failure->getMessage()]));
        }
    }

    /**
     * Runs the scripts that handle the event.
     *
     * @param  BusMessage  $event
     * @return iterable<mixed>
     */
    #[Override]
    public function onEvent(BusMessage $event): iterable
    {
        if (! $this->isWaitedFor($event::class)) {
            return [];
        }

        $occurrenceKey = $event::class.':'.hash('sha256', serialize($event));

        return $this->startRuns($event, $occurrenceKey);
    }

    // ----------[ Internals ]----------

    /**
     * Whether a block of a saved script waits for the hook or the event, so the state does nothing for one none waits for.
     */
    private function isWaitedFor(string|HookType $source): bool
    {
        return array_any($this->registry->triggersFor($source), $this->hasBlocks(...));
    }

    /**
     * Whether a saved script has a block for the trigger.
     */
    private function hasBlocks(RegisteredTrigger $trigger): bool
    {
        return $this->compiledScripts->blocksOf($trigger->name()) !== [];
    }

    /**
     * The one refusal of a stop that carries every line the scripts sent at it, each text once a turn, so the agent
     * goes on and reads them; none when every line was sent before.
     *
     * @param  list<string>  $lines
     * @return iterable<mixed>
     */
    private function refusalOf(array $lines): iterable
    {
        $newLines = array_values(array_unique(array_diff($lines, $this->sentAtStop)));

        if ($newLines === []) {
            return;
        }

        $this->sentAtStop = [
            ...$this->sentAtStop,
            ...$newLines,
        ];

        yield StateResponse::refuseStop(implode("\n", $newLines));
    }

    /**
     * Runs the scripts that wait for the type of hook.
     *
     * @param  HookType  $hookType
     * @param  HookCall  $call
     * @return iterable<mixed>
     */
    private function runHook(HookType $hookType, HookCall $call): iterable
    {
        return $this->runScripts($hookType, $call, ScriptDelivery::inReply());
    }

    /**
     * Runs the blocks of the saved scripts that wait for the source, for this actor when it is in the block's scope; a
     * script that does not wait for it reads nothing.
     *
     * @param  string|HookType  $source
     * @param  object  $occurrence
     * @param  ScriptDelivery  $delivery
     * @return iterable<mixed>
     */
    private function runScripts(string|HookType $source, object $occurrence, ScriptDelivery $delivery): iterable
    {
        $actor = $this->actors->actorOf($this->actorId);

        foreach ($this->typeOf($actor) as $type) {
            foreach ($this->chosenBlocksOf($source, $actor, $type) as [$trigger, $cached]) {
                yield from $this->runBlock($cached, $trigger, $occurrence, $actor, $type, $delivery);
            }
        }
    }

    /**
     * Starts a run of each block of the saved scripts that waits for the event, for this actor when it is in the block's
     * scope; each run takes its steps in a job of its own.
     *
     * @param  BusMessage  $event
     * @param  string  $occurrenceKey
     * @return iterable<int, CreateScriptRunRecordCommand>
     */
    private function startRuns(BusMessage $event, string $occurrenceKey): iterable
    {
        $actor = $this->actors->actorOf($this->actorId);

        foreach ($this->typeOf($actor) as $type) {
            foreach ($this->chosenBlocksOf($event::class, $actor, $type) as [$trigger, $cached]) {
                foreach ($trigger->trigger->valuesFor($event, $actor) as $values) {
                    $start = new ScriptRunStart($cached, $trigger, $actor, $type, $occurrenceKey);

                    yield $start->commandOf($values, []);
                }
            }
        }
    }

    /**
     * The blocks of the saved scripts that wait for the source and run for the actor, each with its trigger.
     *
     * @param  string|HookType  $source
     * @param  Contracts\Actor  $actor
     * @param  RegisteredScope  $type
     * @return iterable<int, array{RegisteredTrigger, CachedBlock}>
     */
    private function chosenBlocksOf(string|HookType $source, Contracts\Actor $actor, RegisteredScope $type): iterable
    {
        foreach ($this->registry->triggersFor($source) as $trigger) {
            foreach ($this->compiledScripts->blocksOf($trigger->name()) as $cached) {
                if ($this->runsFor($cached, $trigger, $actor, $type)) {
                    yield [
                        $trigger,
                        $cached,
                    ];
                }
            }
        }
    }

    /**
     * Runs the block for the actor with the values its trigger gives it.
     *
     * @param  CachedBlock  $cached
     * @param  RegisteredTrigger  $trigger
     * @param  object  $occurrence
     * @param  Contracts\Actor  $actor
     * @param  RegisteredScope  $type
     * @param  ScriptDelivery  $delivery
     * @return iterable<mixed>
     */
    private function runBlock(
        CachedBlock $cached,
        RegisteredTrigger $trigger,
        object $occurrence,
        Contracts\Actor $actor,
        RegisteredScope $type,
        ScriptDelivery $delivery,
    ): iterable {
        $payload = ActorPayload::from(['id' => $actor->getKey(), 'name' => $actor->name(), 'type' => $type->name()]);

        $recipient = $this->registry->recipientOf($type->key());
        $names = ScriptNameResolver::ofRegistry($this->registry);
        $kept = $this->keptValuesOf($cached, $actor);
        $storeValues = array_map(static fn (KeptValue $value): mixed => $value->value(), $kept);
        $storeStarts = array_map(static fn (KeptValue $value): mixed => $value->store->startValue(), $kept);
        $written = [];
        $start = new ScriptRunStart($cached, $trigger, $actor, $type, $delivery->occurrenceKey);

        foreach ($trigger->trigger->valuesFor($occurrence, $actor) as $values) {
            $steps = [];

            $objects = [
                ...$storeValues,
                $trigger->valuesName() => $values,
                'actor' => $payload,
            ];

            $scriptDelivery = $delivery->forScript($cached->scriptName);
            $blocks = [$cached->block];
            $results = $this->runner->run($blocks, $names, $objects, $recipient, $scriptDelivery, $storeStarts);

            foreach ($results as $line => $given) {
                $number = count($steps) + 1;

                $steps[] = ScriptRunStepData::at($number, $line, $given);

                if ($given instanceof StoreWrite) {
                    $written[$given->name] = $given;

                    $storeValues[$given->name] = $given->value;

                    continue;
                }

                if ($given instanceof StoreClear) {
                    $written[$given->name] = $given;

                    $storeValues[$given->name] = $storeStarts[$given->name];

                    continue;
                }

                yield $line => self::toleratedOf($given);
            }

            if ($steps !== []) {
                yield $start->commandOf($values, $steps);
            }
        }

        if ($written !== []) {
            yield new AtomicCommandBatch($this->storeCommandsOf($cached, $actor, $kept, $written));
        }
    }

    /**
     * The stores of the block's script with the values they keep for the actor, by the name the script calls them, each
     * read with a lock until the run's writes commit, so two runs at once both count.
     *
     * @param  CachedBlock  $cached
     * @param  Contracts\Actor  $actor
     * @return array<string, KeptValue>
     */
    private function keptValuesOf(CachedBlock $cached, Contracts\Actor $actor): array
    {
        $kept = [];

        foreach ($cached->stores as $store) {
            $actorId = $store->actorIdFor($actor);
            $scriptId = $store->scriptIdFor($cached->scriptId);
            $query = ScriptStoreValue::query()->of($scriptId, $actorId, $store->name);
            $storeValue = $query->lockForUpdate()->option();

            $kept[$store->nameInScript()] = new KeptValue($store, $storeValue);
        }

        return $kept;
    }

    /**
     * The command that deletes the value a cleared store kept; none when it kept none.
     *
     * @param  KeptValue  $kept
     * @return iterable<int, DeleteScriptStoreValueCommand>
     */
    private function clearCommandsOf(KeptValue $kept): iterable
    {
        foreach ($kept->storeValue as $found) {
            yield new DeleteScriptStoreValueCommand($found->id);
        }
    }

    /**
     * The commands that keep the last change the run made to each of its stores: a value it set, or a store it cleared.
     *
     * @param  CachedBlock  $cached
     * @param  Contracts\Actor  $actor
     * @param  array<string, KeptValue>  $kept
     * @param  array<string, StoreWrite|StoreClear>  $written
     * @return Generator<int, SetScriptStoreValueCommand|DeleteScriptStoreValueCommand>
     */
    private function storeCommandsOf(
        CachedBlock $cached,
        Contracts\Actor $actor,
        array $kept,
        array $written,
    ): Generator {
        foreach ($written as $name => $change) {
            if ($change instanceof StoreClear) {
                yield from $this->clearCommandsOf($kept[$name]);

                continue;
            }

            $store = $kept[$name]->store;
            $actorId = Option::fromValue($store->actorIdFor($actor))->filter(static fn (string $id): bool => $id !== '');
            $storeValueId = $kept[$name]->storeValue->map(static fn (ScriptStoreValue $found): string => $found->id);

            $data = SetScriptStoreValueData::from([
                'name' => $store->name,
                'value' => [
                    'value' => $change->value,
                ],
            ]);

            $scriptId = Option::fromValue($store->scriptIdFor($cached->scriptId))->filter(static fn (string $id): bool => $id !== '');

            yield new SetScriptStoreValueCommand($scriptId, $actorId, $storeValueId, $data);
        }
    }

    /**
     * Whether the block runs for the actor: its scope holds the actor, and its trigger happens for the actor's type.
     *
     * @param  CachedBlock  $cached
     * @param  RegisteredTrigger  $trigger
     * @param  Contracts\Actor  $actor
     * @param  RegisteredScope  $type
     * @return bool
     */
    private function runsFor(
        CachedBlock $cached,
        RegisteredTrigger $trigger,
        Contracts\Actor $actor,
        RegisteredScope $type,
    ): bool {
        $scope = $cached->block->scope->flatMap($this->registry->scopeNamed(...));
        $holdingScope = $scope->filter(fn (RegisteredScope $found): bool => $this->holds($found, $actor, $cached));
        $isInScope = $holdingScope->isDefined();

        return $isInScope && in_array($type->key(), $trigger->trigger->recipients(), true);
    }

    /**
     * A command a script gives, handed to a job that tolerates its refusal; anything else as it is.
     */
    private static function toleratedOf(mixed $value): mixed
    {
        if (! $value instanceof Command) {
            return $value;
        }

        return new RunScriptDispatch($value);
    }

    /**
     * The scope that names the actor's type, such as Journal.Actors.Scope.Agent; none for an actor of no type a script
     * runs for.
     *
     * @param  Contracts\Actor  $actor
     * @return Option<RegisteredScope>
     */
    private function typeOf(Contracts\Actor $actor): Option
    {
        $recipient = array_find($this->registry->recipients(), static fn (ScriptRecipient $found): bool => $found->includes($actor));
        $key = Option::fromValue($recipient)->map(static fn (ScriptRecipient $found): string => $found::key());

        return $key->flatMap($this->scopeOfKey(...));
    }

    /**
     * The scope of the key; none when no domain adds it.
     *
     * @param  string  $key
     * @return Option<RegisteredScope>
     */
    private function scopeOfKey(string $key): Option
    {
        $scope = array_find($this->registry->scopes(), static fn (RegisteredScope $found): bool => $found->key() === $key);

        return Option::fromValue($scope);
    }

    /**
     * Whether the scope holds the actor, for a script of the block's owner.
     */
    private function holds(RegisteredScope $scope, Contracts\Actor $actor, CachedBlock $cached): bool
    {
        return $scope->scope->includes($actor, $cached->ownerId);
    }
}
