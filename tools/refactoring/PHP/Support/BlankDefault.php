<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * A text parameter of a method, a promoted property included, that defaults to a blank string.
 */
final readonly class BlankDefault extends TreeMethod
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
     * The parameter's name without its dollar sign.
     */
    public function name(): string
    {
        /** @var Variable $variable */
        $variable = $this->parameter->var;

        return (string) $variable->name;
    }

    /**
     * The blank string the parameter defaults to.
     */
    public function literal(): String_
    {
        /** @var String_ $literal */
        $literal = $this->parameter->default;

        return $literal;
    }

    /**
     * Whether the parameter is a property of the class too.
     */
    public function isPromoted(): bool
    {
        return $this->parameter->isPromoted();
    }

    /**
     * The parameter as a text whose reads the tool rewrites.
     */
    public function variable(): BlankTextVariable
    {
        return new BlankTextVariable($this->class, $this->method, $this->parameter);
    }
}
