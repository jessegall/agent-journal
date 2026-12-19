<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * A yes-or-no method under a negative name whose whole body is a negation, with the positive name it should have.
 */
final readonly class NegativeQuestion
{
    /**
     * @param  ClassMethod  $method
     * @param  string  $positiveName  the name of the question it negates, such as isOnline for isOffline
     * @param  Expr|null  $negated  what a body of the form ! X negates; none for a negation through an Option
     */
    public function __construct(
        public ClassMethod $method,
        public string $positiveName,
        public Expr|null $negated = null,
    ) {}
}
