<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;

/**
 * The stores of every block that runs for one event: a block reads what an earlier block of the same event wrote, and the
 * last change of each store is saved once, at the end.
 */
final class StoreChangeRecorder
{
    /**
     * Each store the blocks read, by the script, actor and name it is kept under.
     *
     * @var array<string, KeptValue>
     */
    private array $kept = [];

    /**
     * The last change of each store, with the script and actor it is kept under, by the same key.
     *
     * @var array<string, StoreChange>
     */
    private array $changes = [];

    /**
     * The store as the blocks of the event see it, kept with the value saved when the first of them read it.
     *
     * @param  StoreNode  $store
     * @param  string  $scriptId
     * @param  Actor  $actor
     * @return KeptValue
     */
    public function keptFor(StoreNode $store, string $scriptId, Actor $actor): KeptValue
    {
        $key = self::keyOf($store, $scriptId, $actor);

        return $this->kept[$key] ??= new KeptValue($store, self::savedValueOf($store, $scriptId, $actor));
    }

    /**
     * The value that is saved for the store; none when it holds only its start value.
     *
     * @param  StoreNode  $store
     * @param  string  $scriptId
     * @param  Actor  $actor
     * @return Option<ScriptStoreValue>
     */
    private static function savedValueOf(StoreNode $store, string $scriptId, Actor $actor): Option
    {
        $storeScriptId = $store->scriptIdFor($scriptId);
        $actorId = $store->actorIdFor($actor);

        return ScriptStoreValue::query()->of($store->name, $storeScriptId, $actorId)->option();
    }

    /**
     * The value each store holds for the block now, by the name the script calls it.
     *
     * @param  array<string, KeptValue>  $kept
     * @param  string  $scriptId
     * @param  Actor  $actor
     * @return array<string, mixed>
     */
    public function valuesOf(array $kept, string $scriptId, Actor $actor): array
    {
        $values = [];

        foreach ($kept as $name => $value) {
            $values[$name] = $this->valueOf($value->store, $scriptId, $actor);
        }

        return $values;
    }

    /**
     * The value the block reads from the store.
     */
    private function valueOf(StoreNode $store, string $scriptId, Actor $actor): mixed
    {
        $key = self::keyOf($store, $scriptId, $actor);

        return Option::fromArraysValue($this->changes, $key)
            ->map(static fn (StoreChange $changed): mixed => $changed->change->valueAfter($store->startValue()))
            ->getOrCall(fn (): mixed => $this->kept[$key]->value());
    }

    /**
     * Keeps the change a block made to the store.
     */
    public function change(StoreNode $store, string $scriptId, Actor $actor, StoreWrite|StoreClear $change): void
    {
        $key = self::keyOf($store, $scriptId, $actor);

        $storeScriptId = $store->scriptIdFor($scriptId);
        $actorId = $store->actorIdFor($actor);

        $this->changes[$key] = new StoreChange($this->kept[$key], $change, $storeScriptId, $actorId);
    }

    /**
     * The last change of each store that changed.
     *
     * @return list<StoreChange>
     */
    public function changed(): array
    {
        return array_values($this->changes);
    }

    /**
     * The key a store is kept under: its script and its actor where it has them, and its name.
     */
    private static function keyOf(StoreNode $store, string $scriptId, Actor $actor): string
    {
        $storeScriptId = $store->scriptIdFor($scriptId);
        $actorId = $store->actorIdFor($actor);

        return implode("\n", [...$storeScriptId, ...$actorId, $store->name]);
    }
}
