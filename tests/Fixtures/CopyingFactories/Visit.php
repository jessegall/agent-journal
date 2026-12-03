<?php

declare(strict_types=1);

namespace Tests\Fixtures\CopyingFactories;

/**
 * A stored visit the cards are made from.
 */
final readonly class Visit
{
    public function __construct(public string $guest_name, public int $nights) {}
}
