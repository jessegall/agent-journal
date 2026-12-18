<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Stmt\Property;

/**
 * Where a value went, as the flow tracer followed it: what the caller made of each parameter it reached, the hooked
 * properties it fills, and the arguments that hand it on as it is.
 *
 * @template T
 */
final readonly class ValueChain
{
    /**
     * @param  list<T>  $parameters  what the caller made of each parameter of the chain, in the order they were reached
     * @param  list<array{TreeFile, Property}>  $properties  the hooked properties the value fills, with their files
     * @param  array<int, Arg>  $handedArguments  the arguments that hand the value on, by object id
     */
    public function __construct(
        public array $parameters,
        public array $properties,
        public array $handedArguments,
    ) {}

    /**
     * Whether the argument hands the value of the chain on to a parameter of it.
     */
    public function handsOn(Arg $argument): bool
    {
        return isset($this->handedArguments[spl_object_id($argument)]);
    }
}
