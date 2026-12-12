<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClassTerm;

/**
 * A working class named Settings, a word that names one thing.
 */
final readonly class ShelfSettings
{
    public function __construct(private HandlerRegistry $registry) {}
}
