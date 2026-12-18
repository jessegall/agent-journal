<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\BinaryOp;

/**
 * A chain of && or || that repeats one of its checks, or holds a check beside its own negation.
 */
final readonly class RedundantCondition
{
    /**
     * @param  BinaryOp  $chain  the outermost && or || of the chain
     * @param  bool  $isRepeat  whether a check stands twice, rather than beside its negation
     */
    public function __construct(
        public BinaryOp $chain,
        public bool $isRepeat,
    ) {}
}
