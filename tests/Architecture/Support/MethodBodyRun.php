<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;

/**
 * A run of statements in one method that does exactly what another method of the class does whole: the statements,
 * the method they could call, and the arguments that call takes.
 */
final readonly class MethodBodyRun
{
    /**
     * @param  string  $host  the method that holds the run
     * @param  list<Stmt>  $statements
     * @param  string  $method  the method whose body the run repeats
     * @param  bool  $isStatic  whether that method is static
     * @param  list<Expr>  $arguments  the values the run gives that method's parameters, in their order
     */
    public function __construct(
        public string $host,
        public array $statements,
        public string $method,
        public bool $isStatic,
        public array $arguments,
    ) {}
}
