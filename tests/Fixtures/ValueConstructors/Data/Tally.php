<?php

declare(strict_types=1);

namespace Tests\Fixtures\ValueConstructors\Data;

use Spatie\LaravelData\Data;

/**
 * A count with its named constructors, which build it and are never found.
 */
final class Tally extends Data
{
    public function __construct(public readonly int $count) {}

    public static function of(int $count): self
    {
        return new self($count);
    }

    public function plus(int $more): self
    {
        return new self($this->count + $more);
    }
}
