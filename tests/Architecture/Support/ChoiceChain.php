<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;

/**
 * A chain of ifs or ternaries that picks one of several fixed values, each by its own yes-or-no answer.
 */
final readonly class ChoiceChain
{
    /**
     * @param  Node  $start  the first if or the outer ternary of the chain
     * @param  int  $values  how many values it picks from, the last one included
     */
    public function __construct(
        public Node $start,
        public int $values,
    ) {}
}
