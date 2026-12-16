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
use App\Engine\Scripting\ScriptBindingRegistry;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\Scripting\ScriptRegistry;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextAccess;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\AnyEventReceiver;
use App\Engine\States\Contracts\CommandRequestReceiver;
use App\Engine\States\Contracts\ContextSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Dto\ActorPayload;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptNameResolver;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;
use Domain\Scripts\Runs\CachedBlock;
use Domain\Scripts\Runs\CompiledScriptCache;
use Domain\Scripts\Runs\KeptValue;
use Domain\Scripts\Runs\ScriptChain;
use Domain\Scripts\Runs\StoreChangeRecorder;
use Domain\Scripts\Runs\StoreClear;
use Domain\Scripts\Runs\StoreWrite;
use Generator;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Throwable;

/**
 * The root state of every agent: it runs every saved script's handlers for the agent's hooks and the journal's
 * events.
 */
#[State(Contracts\Actor::class, 'scripts.root', isRoot: true)]
final class ScriptsRootState extends ActorState implements AnyEventReceiver, CommandRequestReceiver, ContextSource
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
        private readonly ScriptChain $chain,
        private readonly ScriptBindingRegistry $bindings,
    ) {}

    /**
     * Whether a block of a saved script waits for events of the class.
     */
    #[Override]
    public function receivesEvent(string $event): bool
    {
        return $this->isWaitedFor($event);
    }

    /**
     * Who may read the lines the scripts give: nobody, as nothing proves where their words came from.
     */
    #[Override]
    public function contextAccess(): ContextAccess
    {
        return ContextAccess::closed();
    }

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
     * @return Generator<mixed, mixed>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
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
     * @return Generator<mixed, mixed>
     */
    #[Override]
    public function onCommandRequested(Command $command): Generator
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

        return $this->runScripts($event::class, $event, ScriptDelivery::later($occurrenceKey));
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
     * @return Generator<mixed, mixed>
     */
    private function refusalOf(array $lines): Generator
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
     * @return Generator<mixed, mixed>
     */
    private function runScripts(string|HookType $source, object $occurrence, ScriptDelivery $delivery): Generator
    {
        if ($this->chain->isAtLimit()) {
            yield from $this->chainNotices();

            return;
        }

        $actor = $this->actors->actorOf($this->actorId);
        $records = $this->bindings->recordsOf($actor);
        $changes = new StoreChangeRecorder();

        foreach ($this->typeOf($actor) as $type) {
            foreach ($this->registry->triggersFor($source) as $trigger) {
                $blocks = $this->compiledScripts->blocksOf($trigger->name());

                $chosen = array_filter(
                    $blocks,
                    fn (CachedBlock $cached): bool => self::isBoundFor($cached, $records) && $this->runsFor($cached, $trigger, $actor, $type),
                );

                foreach ($chosen as $cached) {
                    $this->chain->enter($cached->scriptId);

                    yield from $this->runBlock($cached, $trigger, $occurrence, $actor, $type, $delivery, $changes);
                }
            }
        }

        if ($changes->changed() !== []) {
            yield new AtomicCommandBatch($this->storeCommandsOf($changes));
        }
    }

    /**
     * One notice to each writer of a script in a chain that went as deep as a chain may go; none after the first.
     *
     * @return Generator<mixed, mixed>
     */
    private function chainNotices(): Generator
    {
        if (! $this->chain->isFirstNotice()) {
            return;
        }

        $text = __('scripts.chain.notice', ['limit' => ScriptChain::LIMIT]);
        $chainScripts = Script::query()->findMany($this->chain->scriptIds());
        $scriptsByWriter = $chainScripts->groupBy('actor_id');

        foreach ($scriptsByWriter as $writerId => $scripts) {
            $names = $scripts->pluck('name')->implode(', ');

            yield from $this->noticeTo((string) $writerId, $names, $text);
        }
    }

    /**
     * The text sent to the actor the way a script sends it to an actor of its type.
     *
     * @param  string  $actorId
     * @param  string  $scriptNames
     * @param  string  $text
     * @return Generator<mixed, mixed>
     */
    private function noticeTo(string $actorId, string $scriptNames, string $text): Generator
    {
        $writer = $this->actors->actorOf($actorId);
        $names = ScriptNameResolver::ofRegistry($this->registry);
        $scriptDelivery = ScriptDelivery::later('chain:'.$actorId)->forScript($scriptNames);

        foreach ($this->typeOf($writer) as $type) {
            $objects = [
                'actor' => ActorPayload::ofActor($writer, $type),
            ];

            foreach ($this->registry->recipientOf($type->key()) as $recipient) {
                $run = new ScriptEvaluation($objects, new Some($recipient), $names, $scriptDelivery, []);

                yield self::toleratedOf($recipient->send($run, $text));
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
     * @param  StoreChangeRecorder  $changes
     * @return Generator<mixed, mixed>
     */
    private function runBlock(
        CachedBlock $cached,
        RegisteredTrigger $trigger,
        object $occurrence,
        Contracts\Actor $actor,
        RegisteredScope $type,
        ScriptDelivery $delivery,
        StoreChangeRecorder $changes,
    ): Generator {
        $payload = ActorPayload::ofActor($actor, $type);

        $recipient = $this->registry->recipientOf($type->key());
        $names = ScriptNameResolver::ofRegistry($this->registry);
        $kept = $this->keptValuesOf($cached, $actor, $changes);
        $storeValues = $changes->valuesOf($kept, $cached->scriptId, $actor);
        $storeStarts = array_map(static fn (KeptValue $value): mixed => $value->store->startValue(), $kept);

        foreach ($trigger->trigger->valuesFor($occurrence, $actor) as $values) {
            $objects = [
                ...$storeValues,
                $cached->block->valuesName => $values,
                'actor' => $payload,
            ];

            $scriptDelivery = $delivery->forScript($cached->scriptName);
            $blocks = [$cached->block];
            $results = $this->runner->run($blocks, $names, $objects, $recipient, $scriptDelivery, $storeStarts);

            foreach ($results as $line => $given) {
                if ($given instanceof StoreWrite) {
                    $changes->change($kept[$given->name]->store, $cached->scriptId, $actor, $given);

                    $storeValues[$given->name] = $given->value;

                    continue;
                }

                if ($given instanceof StoreClear) {
                    $changes->change($kept[$given->name]->store, $cached->scriptId, $actor, $given);

                    $storeValues[$given->name] = $storeStarts[$given->name];

                    continue;
                }

                yield $line => self::toleratedOf($given);
            }
        }
    }

    /**
     * The stores of the block's script with the values they keep for the actor, by the name the script calls them, each
     * read once for the event with a lock until its writes commit, so two runs at once both count.
     *
     * @param  CachedBlock  $cached
     * @param  Contracts\Actor  $actor
     * @param  StoreChangeRecorder  $changes
     * @return array<string, KeptValue>
     */
    private function keptValuesOf(CachedBlock $cached, Contracts\Actor $actor, StoreChangeRecorder $changes): array
    {
        $kept = [];

        foreach ($cached->stores as $store) {
            $saved = self::savedValueOf($store, $cached, $actor);

            $kept[$store->nameInScript()] = $changes->keptFor($store, $cached->scriptId, $actor, $saved);
        }

        return $kept;
    }

    /**
     * The value the store keeps for the actor, read with a lock until the event's writes commit.
     *
     * @param  StoreNode  $store
     * @param  CachedBlock  $cached
     * @param  Contracts\Actor  $actor
     * @return Option<ScriptStoreValue>
     */
    private static function savedValueOf(StoreNode $store, CachedBlock $cached, Contracts\Actor $actor): Option
    {
        $actorId = $store->actorIdFor($actor);
        $scriptId = $store->scriptIdFor($cached->scriptId);

        return ScriptStoreValue::query()->of($scriptId, $actorId, $store->name)->lockForUpdate()->option();
    }

    /**
     * The command that deletes the value a cleared store kept; none when it kept none.
     *
     * @param  KeptValue  $kept
     * @return Generator<int, DeleteScriptStoreValueCommand>
     */
    private function clearCommandsOf(KeptValue $kept): Generator
    {
        foreach ($kept->storeValue as $found) {
            yield new DeleteScriptStoreValueCommand($found->id);
        }
    }

    /**
     * The commands that keep the last change the event made to each store: a value it set, or a store it cleared.
     *
     * @param  StoreChangeRecorder  $changes
     * @return Generator<int, SetScriptStoreValueCommand|DeleteScriptStoreValueCommand>
     */
    private function storeCommandsOf(StoreChangeRecorder $changes): Generator
    {
        foreach ($changes->changed() as $changed) {
            if ($changed->change instanceof StoreClear) {
                yield from $this->clearCommandsOf($changed->kept);

                continue;
            }

            $scriptId = Option::fromValue($changed->scriptId)->filter(static fn (string $id): bool => $id !== '');
            $actorId = Option::fromValue($changed->actorId)->filter(static fn (string $id): bool => $id !== '');
            $storeValueId = $changed->kept->storeValue->map(static fn (ScriptStoreValue $found): string => $found->id);

            $value = $changed->change->valueAfter($changed->kept->store);

            $data = SetScriptStoreValueData::from([
                'name' => $changed->kept->store->name,
                'value' => [
                    'value' => $value,
                ],
            ]);

            yield new SetScriptStoreValueCommand($scriptId, $actorId, $storeValueId, $data);
        }
    }

    /**
     * Whether the block's script is of everybody, or belongs to one of the records the actor has.
     *
     * @param  CachedBlock  $cached
     * @param  list<string>  $records
     * @return bool
     */
    private static function isBoundFor(CachedBlock $cached, array $records): bool
    {
        return $cached->binding === '' || in_array($cached->binding, $records, true);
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
