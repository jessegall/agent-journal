<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * A parameter of a method, a promoted property included, that a value is handed to.
 */
readonly class FlowParameter extends TreeMethod
{
    /**
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @param  string  $className  the full name of the class
     * @param  ClassMethod  $method
     * @param  Param  $parameter
     * @param  int  $position  the parameter's place in the method's list
     */
    public function __construct(
        TreeFile $file,
        ClassLike $class,
        string $className,
        ClassMethod $method,
        public Param $parameter,
        public int $position,
    ) {
        parent::__construct($file, $class, $className, $method);
    }

    /**
     * The parameter's name, without its $.
     */
    public function name(): string
    {
        /**
         * @var Variable $variable
         */
        $variable = $this->parameter->var;

        /**
         * @var string $name
         */
        $name = $variable->name;

        return $name;
    }

    /**
     * Whether the parameter is a property of the class too.
     */
    public function isPromoted(): bool
    {
        return $this->parameter->isPromoted();
    }
}
