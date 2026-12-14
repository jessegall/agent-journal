<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

/**
 * A value a run gave a store, by the name the script calls the store, which is kept when the run ends.
 */
final readonly class StoreWrite
{
    public function __construct(public string $name, public mixed $value) {}
}
