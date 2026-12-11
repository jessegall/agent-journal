<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Collection;

use Spatie\LaravelData\Data;

/**
 * One title on a shelf; Spatie builds it from a plain title through fromTitle().
 */
final class Book extends Data
{
    public function __construct(public readonly string $title) {}

    public static function fromTitle(string $title): self
    {
        return new self($title);
    }
}
