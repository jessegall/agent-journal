<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\Return_;

/**
 * A returned Option of a value that is always there, filtered by a condition that never reads it: an if in disguise.
 */
final readonly class SureOptionFilter
{
    public function __construct(
        public Return_ $statement,
        public Expr $value,
        public Expr $condition,
        public bool $isNegated,
    ) {}
}
