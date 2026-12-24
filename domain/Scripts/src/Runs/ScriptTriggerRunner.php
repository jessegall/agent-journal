<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\EventSourceRegistry;
use App\Engine\Options\Option;
use App\Engine\States\Enums\HookType;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Dto\ActorPayload;
use Domain\Scripts\Jobs\SendScriptText;
use Domain\Scripts\Language\RegisteredScope;
use Domain\Scripts\Language\RegisteredTrigger;
use Domain\Scripts\Language\ScriptBindingRegistry;
use Domain\Scripts\Language\ScriptNameResolver;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Language\ScriptRunner;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;
use Domain\Scripts\Runs\Contracts\StoreValueChange;
use Generator;

/**
 * Runs the compiled script blocks a trigger reaches for an actor, and gives what they yield: lines, answers, the commands
 * their kept values need and the notices of a chain that ran too long.
 */
final readonly class ScriptTriggerRunner
{
    public function __construct(
        private ScriptRunner $runner,
        private ActorResolver $actors,
        private ScriptRegistry $registry,
        private CompiledScriptCache $compiledScripts,
        private ScriptChain $chain,
        private ScriptBindingRegistry $bindings,
        private EventSourceRegistry $sources,
    ) {}

    /**
     * Whether a block of a saved script waits for the hook, the event or the command.
     */
    public function isWaitedFor(string|HookType $source): bool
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
     * Runs the blocks of the saved scripts that wait for the source, for this actor when it is in the block's scope; a
     * source no block waits for reads nothing, not even the actor.
     *
     * @param  string  $actorId
     * @param  string|HookType  $source
     * @param  object  $occurrence
     * @param  ScriptDeliveryData  $delivery
     * @return Generator<mixed, mixed>
     */
    public function evaluate(
        string $actorId,
        string|HookType $source,
        object $occurrence,
        ScriptDeliveryData $delivery,
    ): Generator {
        if (! $this->isWaitedFor($source)) {
            return;
        }

        if ($occurrence instanceof BusMessage) {
            $this->chain->followChain($this->sources->chainOf($occurrence));
        }

        if ($this->chain->isAtLimit()) {
            yield from $this->chainNotices();

            return;
        }

        yield from $this->runAndStore($actorId, $source, $occurrence, $delivery);
    }

    /**
     * Runs the blocks that wait for the source, then writes what they changed in their stores in one step.
     *
     * @param  string  $actorId
     * @param  string|HookType  $source
     * @param  object  $occurrence
     * @param  ScriptDeliveryData  $delivery
     * @return Generator<mixed, mixed>
     */
    private function runAndStore(
        string $actorId,
        string|HookType $source,
        object $occurrence,
        ScriptDeliveryData $delivery,
    ): Generator {
        $changes = new StoreChangeRecorder();

        yield from $this->runBlocks($actorId, $source, $occurrence, $delivery, $changes);

        if ($changes->changed() !== []) {
            yield new AtomicCommandBatch($this->storeCommandsOf($changes));
        }
    }

    /**
     * Runs each block that waits for the source and has the actor in its scope.
     *
     * @param  string  $actorId
     * @param  string|HookType  $source
     * @param  object  $occurrence
     * @param  ScriptDeliveryData  $delivery
     * @param  StoreChangeRecorder  $changes
     * @return Generator<mixed, mixed>
     */
    private function runBlocks(
        string $actorId,
        string|HookType $source,
        object $occurrence,
        ScriptDeliveryData $delivery,
        StoreChangeRecorder $changes,
    ): Generator {
        $actor = $this->actors->actorOf($actorId);
        $records = $this->bindings->recordsOf($actor);

        foreach ($this->typeOf($actor) as $type) {
            foreach ($this->registry->triggersFor($source) as $trigger) {
                $blocks = $this->compiledScripts->blocksOf($trigger->name());
                $chosen = array_filter($blocks, $this->isChosen(?, $records, $trigger, $actor, $type));

                foreach ($chosen as $cached) {
                    $this->chain->enter($cached->scriptId);

                    yield from $this->runBlock($cached, $trigger, $occurrence, $actor, $type, $delivery, $changes);
                }
            }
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
        $delivery = ScriptDeliveryData::forOccurrence('chain:'.$actorId)->forScript($scriptNames);

        foreach ($this->typeOf($writer) as $type) {
            foreach ($this->registry->recipientOf($type->key()) as $recipient) {
                yield new SendScriptText($recipient::class, $actorId, $delivery, $text);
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
     * @param  ScriptDeliveryData  $delivery
     * @param  StoreChangeRecorder  $changes
     * @return Generator<mixed, mixed>
     */
    private function runBlock(
        CachedBlock $cached,
        RegisteredTrigger $trigger,
        object $occurrence,
        Contracts\Actor $actor,
        RegisteredScope $type,
        ScriptDeliveryData $delivery,
        StoreChangeRecorder $changes,
    ): Generator {
        $payload = ActorPayload::ofActor($actor, $type);

        $recipient = $this->registry->recipientOf($type->key());
        $names = ScriptNameResolver::ofRegistry($this->registry);
        $kept = $this->keptValuesOf($cached, $actor, $changes);
        $storeValues = $changes->valuesOf($kept, $cached->scriptId, $actor);
        $storeStarts = array_map(static fn (KeptValue $value): mixed => $value->store->startValue(), $kept);

        foreach ($this->valuesFor($trigger, $occurrence, $actor) as $values) {
            $objects = [
                ...$storeValues,
                $cached->block->valuesName => $values,
                'actor' => $payload,
            ];

            $scriptDelivery = $delivery->forScript($cached->scriptName);
            $blocks = [$cached->block];
            $results = $this->runner->run($blocks, $names, $objects, $scriptDelivery, $storeStarts, $recipient);

            foreach ($results as $line => $given) {
                if ($given instanceof StoreValueChange) {
                    $changes->change($kept[$given->name]->store, $cached->scriptId, $actor, $given);

                    $storeValues[$given->name] = $given->valueAfter($storeStarts[$given->name]);

                    continue;
                }

                yield $line => $given;
            }
        }
    }

    /**
     * The owner supplied values of an event or the values of an older script trigger.
     *
     * @param  RegisteredTrigger  $trigger
     * @param  object  $occurrence
     * @param  Contracts\Actor  $actor
     * @return Option<object>
     */
    private function valuesFor(RegisteredTrigger $trigger, object $occurrence, Contracts\Actor $actor): Option
    {
        if ($occurrence instanceof BusMessage) {
            foreach ($this->sources->valuesOf($occurrence) as $source) {
                return $source->valuesFor($occurrence, $actor);
            }
        }

        return $trigger->trigger->valuesFor($occurrence, $actor);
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
        $scriptId = $store->scriptIdFor($cached->scriptId);
        $actorId = $store->actorIdFor($actor);

        return ScriptStoreValue::query()->of($store->name, $scriptId, $actorId)->lockForUpdate()->option();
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

            $storeValueId = $changed->kept->storeValue->map(static fn (ScriptStoreValue $found): string => $found->id);

            $value = $changed->change->valueAfter($changed->kept->store->startValue());

            $data = SetScriptStoreValueData::new(
                $changed->kept->store->name,
                StoreValueData::from(['value' => $value]),
            );

            yield new SetScriptStoreValueCommand($changed->scriptId, $changed->actorId, $storeValueId, $data);
        }
    }

    /**
     * Whether the block runs for the actor: open to it, bound to its records and reached through its scope and type.
     *
     * @param  CachedBlock  $cached
     * @param  list<string>  $records
     * @param  RegisteredTrigger  $trigger
     * @param  Contracts\Actor  $actor
     * @param  RegisteredScope  $type
     * @return bool
     */
    private function isChosen(
        CachedBlock $cached,
        array $records,
        RegisteredTrigger $trigger,
        Contracts\Actor $actor,
        RegisteredScope $type,
    ): bool {
        return $cached->isOpenTo($actor)
            && self::isBoundFor($cached, $records)
            && $this->runsFor($cached, $trigger, $actor, $type);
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
        foreach ($cached->binding as $binding) {
            return in_array($binding, $records, true);
        }

        return true;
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
        $block = $cached->block;
        $scope = $block->scope->flatMap($this->registry->scopeNamed(...));
        $holdingScope = $scope->filter($this->holds(?, $actor, $cached));
        $isInScope = $holdingScope->isDefined();

        return $isInScope && $trigger->happensFor($type->key());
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
        $recipients = $this->registry->recipients();
        $recipient = array_find($recipients, static fn (ScriptRecipient $found): bool => $found->includes($actor));

        $key = Option::fromValue($recipient)
            ->map(static fn (ScriptRecipient $found): string => ActorKey::of($found)->key);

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
        $scopes = $this->registry->scopes();
        $scope = array_find($scopes, static fn (RegisteredScope $found): bool => $found->key() === $key);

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
