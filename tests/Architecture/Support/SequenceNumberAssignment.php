<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;

/**
 * A column a model numbers by hand: the statement that sets it, the method it stands in, the local the number passes
 * through, and what the number counts.
 */
final readonly class SequenceNumberAssignment
{
    /**
     * @param  Expression  $statement  the statement that sets the column
     * @param  PropertyFetch  $target  the column the statement sets, on its record
     * @param  string  $column  the name of that column
     * @param  ClassMethod  $method  the method the statement stands in
     * @param  string  $countedColumn  the column whose sequence or highest value the number follows
     * @param  Expr|null  $record  the record whose related records the number counts among; null for the whole sequence
     * @param  Assign|null  $local  the assignment of the local the number passes through, when it passes through one
     */
    public function __construct(
        public Expression $statement,
        public PropertyFetch $target,
        public string $column,
        public ClassMethod $method,
        public string $countedColumn,
        public Expr|null $record = null,
        public Assign|null $local = null,
    ) {}
}
