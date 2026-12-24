<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * A text parameter of a method, a promoted property included, that defaults to a blank string, that a call gives one,
 * or that one is handed on to: a place of an Option's chain.
 */
final readonly class BlankDefault extends FlowParameter
{
    /**
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @param  string  $className  the full name of the class
     * @param  ClassMethod  $method
     * @param  Param  $parameter
     * @param  int  $position  the parameter's place in the method's list
     * @param  String_|null  $passed  the blank string a call gives it; none for one that defaults to a blank string
     */
    public function __construct(
        TreeFile $file,
        ClassLike $class,
        string $className,
        ClassMethod $method,
        Param $parameter,
        int $position,
        public String_|null $passed = null,
    ) {
        parent::__construct($file, $class, $className, $method, $parameter, $position);
    }

    /**
     * The same parameter of a chain, as a place an Option reaches.
     */
    public static function of(FlowParameter $parameter): self
    {
        if ($parameter instanceof self) {
            return $parameter;
        }

        return new self(
            $parameter->file,
            $parameter->class,
            $parameter->className,
            $parameter->method,
            $parameter->parameter,
            $parameter->position,
        );
    }

    /**
     * Whether the parameter takes new None() as its default once it is an Option: it had a default, or every
     * parameter after it has one.
     */
    public function takesNoneDefault(): bool
    {
        $later = array_slice($this->method->params, $this->position + 1);

        return $this->parameter->default !== null || array_all($later, static fn (Param $parameter): bool => $parameter->default !== null);
    }

    /**
     * The blank string the parameter defaults to, or the one a call gives it.
     */
    public function literal(): String_
    {
        /**
         * @var String_ $literal
         */
        $literal = $this->passed ?? $this->parameter->default;

        return $literal;
    }

    /**
     * The parameter as a text whose reads the tool rewrites.
     */
    public function variable(): TreeVariable
    {
        return new TreeVariable($this->class, $this->method, $this->parameter);
    }
}
