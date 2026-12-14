<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Scripts\Models\ScriptStoreValue;
use Domain\Scripts\Nodes\StoreNode;
use PhpOption\Option;

/**
 * A store of a script with the value it keeps for the run: the one saved, or its first value before anything set it.
 */
final readonly class KeptValue
{
    /**
     * @param  StoreNode  $store
     * @param  Option<ScriptStoreValue>  $storeValue  the saved value; none before anything set it
     */
    public function __construct(public StoreNode $store, public Option $storeValue) {}

    /**
     * The value the run reads.
     */
    public function value(): mixed
    {
        return $this->storeValue->map(self::valueOf(...))->getOrCall($this->store->startValue(...));
    }

    /**
     * The script whose store this is; none for a global store.
     *
     * @param  string  $scriptId
     * @return Option<string>
     */
    public function scriptIdOf(string $scriptId): Option
    {
        return Option::fromValue($this->store->scriptIdFor($scriptId))->filter(static fn (string $id): bool => $id !== '');
    }

    /**
     * The actor whose store this is; none for a store of no actor.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function actorIdOf(Actor $actor): Option
    {
        return Option::fromValue($this->store->actorIdFor($actor))->filter(static fn (string $id): bool => $id !== '');
    }

    /**
     * The saved value's id; none before anything set it.
     *
     * @return Option<string>
     */
    public function storeValueId(): Option
    {
        return $this->storeValue->map(static fn (ScriptStoreValue $found): string => $found->id);
    }

    /**
     * The value the saved store value keeps.
     */
    private static function valueOf(ScriptStoreValue $storeValue): mixed
    {
        return $storeValue->asResource()->value->value;
    }
}
