<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

/**
 * Content that differs from place to place, which an extracted component takes in a slot.
 */
final readonly class ComponentSlot
{
    /**
     * @param  string|null  $name  a name from the component every place puts there; none when they put different things
     * @param  list<array{int, int}>  $ranges  where the content stands in the file of each place
     */
    public function __construct(
        public string|null $name,
        public array $ranges,
    ) {}
}
