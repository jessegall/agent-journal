<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use PhpOption\Option;

/**
 * One step a run is at: its number, its line, what the block gave there and, for a set, the value the store held before.
 */
final readonly class StepAt
{
    public function __construct(
        public int $number,
        public int $line,
        public mixed $given,
        public mixed $read,
    ) {}

    /**
     * What the step does to a store; none for a step that changes no store.
     *
     * @return Option<StoreEdit>
     */
    public function storeEdit(): Option
    {
        return Option::fromValue($this->given)->filter(static fn (mixed $given): bool => $given instanceof StoreEdit);
    }
}
