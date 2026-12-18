<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;

/**
 * A node of a file and the node that takes its place.
 */
final readonly class NodeReplacement
{
    public function __construct(
        public Node $old,
        public Node $new,
    ) {}
}
