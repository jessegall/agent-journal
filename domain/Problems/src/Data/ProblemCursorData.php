<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;

/**
 * What a page cursor of the problems lists holds: the list and viewer it was made for, and the page's first row.
 *
 * @deprecated
 */
final class ProblemCursorData extends Data
{
    public function __construct(
        #[MapName('l')]
        public readonly string $list,
        #[MapName('v')]
        public readonly string $viewer,
        #[MapName('o')]
        public readonly int $offset,
    ) {}
}
