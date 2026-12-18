<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;

/**
 * A yes-or-no that a page's class joins with && or || from two or more sources and uses to choose what it shows.
 */
final readonly class GuessedStatus
{
    /**
     * @param  Node  $place  the method's name, or the assignment of the local
     * @param  string  $name  the method's name, or the method and the local as Method $local
     * @param  list<string>  $sources  the properties of the sources it reads, in name order
     */
    public function __construct(
        public Node $place,
        public string $name,
        public array $sources,
    ) {}
}
