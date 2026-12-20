<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs\Contracts;

/**
 * A change a run made to the value of a store.
 */
interface StoreValueChange
{
    /**
     * The name the script calls the store.
     */
    public string $name { get; }

    /**
     * The value the store holds after this change, when it starts at the first value.
     */
    public function valueAfter(mixed $startValue): mixed;
}
