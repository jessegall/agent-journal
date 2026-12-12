<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClassTerm;

/**
 * A value whose plural name is fine: it only holds options.
 */
final readonly class ShelfOptions
{
    public function __construct(public string $label, public int $width) {}
}
