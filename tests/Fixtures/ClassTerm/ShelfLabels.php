<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClassTerm;

/**
 * A working class named after the things it handles.
 */
final readonly class ShelfLabels
{
    public function __construct(private HandlerRegistry $registry) {}
}
