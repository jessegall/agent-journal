<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\Assign;

/**
 * One read of a model's records a command handler keeps in a local: the assignment, the local, the model it reads and
 * whether it reads a list.
 */
final readonly class HandedRead
{
    /**
     * @param  Assign  $assign
     * @param  string  $variable
     * @param  class-string  $model
     * @param  bool  $isList
     */
    public function __construct(
        public Assign $assign,
        public string $variable,
        public string $model,
        public bool $isList,
    ) {}
}
