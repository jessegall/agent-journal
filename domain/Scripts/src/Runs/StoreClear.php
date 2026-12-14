<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

/**
 * A store a run made start at its first value again, by the name the script calls the store.
 */
final readonly class StoreClear
{
    public function __construct(public string $name) {}
}
