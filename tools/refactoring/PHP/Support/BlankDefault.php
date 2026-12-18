<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Support\CallTargetReader;

/**
 * A text parameter of a method, a promoted property included, that defaults to a blank string.
 */
final readonly class BlankDefault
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
        public TreeFile $file,
        public ClassLike $class,
        public string $className,
        public ClassMethod $method,
        public Param $parameter,
        public int $position,
    ) {}

    /**
     * The method as a call names it, Class::method.
     */
    public function target(): string
    {
        return CallTargetReader::targetOf($this->className, $this->method->name->toString());
    }

    /**
     * The word every call of the method writes: the short name of the class for a constructor, else the method's name.
     */
    public function word(): string
    {
        if ($this->isConstructor()) {
            return new Name($this->className)->getLast();
        }

        return $this->method->name->toString();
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
     * Whether the method is the class's constructor.
     */
    public function isConstructor(): bool
    {
        return $this->method->name->toLowerString() === CallTargetReader::CONSTRUCTOR;
    }

    /**
     * Whether the parameter is a property of the class too.
     */
    public function isPromoted(): bool
    {
        return $this->parameter->isPromoted();
    }
}
