<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * How much is drawn for an element with all it names, and how many names deep that goes.
 */
final readonly class DrawnSize
{
    public function __construct(
        public int $elements,
        public int $depth,
    ) {}
}
