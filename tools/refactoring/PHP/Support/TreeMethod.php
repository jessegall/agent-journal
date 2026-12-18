<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use Tests\Architecture\Support\CallTargetReader;

/**
 * A method of a named class in a file of the tree.
 */
readonly class TreeMethod
{
    /**
     * @param  TreeFile  $file
     * @param  ClassLike  $class
     * @param  string  $className  the full name of the class
     * @param  ClassMethod  $method
     */
    public function __construct(
        public TreeFile $file,
        public ClassLike $class,
        public string $className,
        public ClassMethod $method,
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
     * Whether the method is the class's constructor.
     */
    public function isConstructor(): bool
    {
        return $this->method->name->toLowerString() === CallTargetReader::CONSTRUCTOR;
    }

    /**
     * The class the node is written in, none outside a class.
     */
    public static function classOf(Node $node): ClassLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    /**
     * The method, function, closure or arrow function the node is written in, none outside all of them.
     */
    public static function functionOf(Node $node): FunctionLike|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! self::isFunction($parent)) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent;
    }

    /**
     * Whether the node is a scope of its own variables: a method, a function, a closure or an arrow function.
     */
    private static function isFunction(Node $node): bool
    {
        return $node instanceof ClassMethod || $node instanceof Function_ || $node instanceof Closure || $node instanceof ArrowFunction;
    }
}
