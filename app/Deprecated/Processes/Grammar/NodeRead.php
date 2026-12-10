<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

/**
 * The node a grammar rule read.
 *
 * @deprecated
 */
final readonly class NodeRead
{
    public function __construct(public int $node) {}
}
