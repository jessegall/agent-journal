<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;

/**
 * Every place of the tree that fills the parameters of a constructor, by the class that declares it: a new, an
 * attribute and a parent::__construct(), also of a class that inherits the constructor, the keyed array given to its
 * from(), and the properties a clone of $this changes.
 */
final class ConstructorUseIndex
{
    /**
     * The name of a constructor.
     */
    private const string CONSTRUCTOR = '__construct';

    /**
     * The calls that give the arguments of a constructor, by the class that declares it, each with its file.
     *
     * @var array<string, list<array{TreeFile, New_|Attribute|StaticCall}>>
     */
    private array $calls = [];

    /**
     * The items of the keyed arrays given to from(), by the declaring class and the key, each with its file.
     *
     * @var array<string, list<array{TreeFile, ArrayItem}>>
     */
    private array $fromItems = [];

    /**
     * The items of the keyed arrays a clone of $this is given, by the declaring class and the key, each with its file.
     *
     * @var array<string, list<array{TreeFile, ArrayItem}>>
     */
    private array $cloneItems = [];

    /**
     * The class whose constructor builds each class the code names; null for one outside the tree.
     *
     * @var array<string, string|null>
     */
    private array $declaringClasses = [];

    public function __construct(private readonly CodebaseTree $tree, TreeNodeIndex $nodes)
    {
        foreach ([
            New_::class,
            Attribute::class,
            StaticCall::class,
        ] as $type) {
            foreach ($nodes->nodesOf($type) as [$file, $call]) {
                $this->addCall($file, $call);
            }
        }

        foreach ($nodes->nodesOf(FuncCall::class) as [$file, $call]) {
            $this->addClone($file, $call);
        }
    }

    /**
     * The calls that give the arguments of the class's constructor.
     *
     * @param  string  $className
     * @return list<array{TreeFile, New_|Attribute|StaticCall}>
     */
    public function callsOf(string $className): array
    {
        return $this->calls[$className] ?? [];
    }

    /**
     * The items given to from() for the property of the class.
     *
     * @param  string  $className
     * @param  string  $property
     * @return list<array{TreeFile, ArrayItem}>
     */
    public function fromItemsOf(string $className, string $property): array
    {
        return $this->fromItems["{$className}::{$property}"] ?? [];
    }

    /**
     * The items a clone of $this is given for the property of the class.
     *
     * @param  string  $className
     * @param  string  $property
     * @return list<array{TreeFile, ArrayItem}>
     */
    public function cloneItemsOf(string $className, string $property): array
    {
        return $this->cloneItems["{$className}::{$property}"] ?? [];
    }

    /**
     * The parameter of the constructor a from() item fills, with the class that declares it, by that key.
     *
     * @return iterable<array{Param, list<array{TreeFile, ArrayItem}>}>
     */
    public function filledParameters(): iterable
    {
        foreach ($this->fromItems as $key => $items) {
            [$className, $name] = explode('::', $key);

            foreach ($this->tree->classDeclaration($className)?->getMethod(self::CONSTRUCTOR)->params ?? [] as $parameter) {
                if ($parameter->var instanceof Variable && $parameter->var->name === $name) {
                    yield [
                        $parameter,
                        $items,
                    ];
                }
            }
        }
    }

    /**
     * Notes the call when it builds a class of the tree, or makes one with from().
     */
    private function addCall(TreeFile $file, New_|Attribute|StaticCall $call): void
    {
        $class = $call instanceof Attribute ? $call->name : $call->class;
        $className = $class instanceof Name ? self::classNameOf($class, $call) : null;
        $declaringClass = $className === null ? null : $this->declaringClassOf($className);

        if ($declaringClass === null) {
            return;
        }

        $method = $call instanceof StaticCall && $call->name instanceof Identifier ? $call->name->toString() : self::CONSTRUCTOR;

        if ($method === self::CONSTRUCTOR) {
            $this->calls[$declaringClass][] = [
                $file,
                $call,
            ];
        }

        if ($method === 'from') {
            $this->fromItems = self::withItems($this->fromItems, $declaringClass, $file, $call->args[0] ?? null);
        }
    }

    /**
     * Notes the properties a clone of $this changes.
     */
    private function addClone(TreeFile $file, FuncCall $call): void
    {
        $isClone = $call->name instanceof Name && $call->name->toLowerString() === 'clone' && count($call->args) === 2;
        $object = $isClone && $call->args[0] instanceof Arg ? $call->args[0]->value : null;
        $className = TreeMethod::classOf($call)?->namespacedName?->toString();

        if (! $object instanceof Variable || $object->name !== 'this' || $className === null) {
            return;
        }

        $declaringClass = $this->declaringClassOf($className);

        if ($declaringClass !== null) {
            $this->cloneItems = self::withItems($this->cloneItems, $declaringClass, $file, $call->args[1]);
        }
    }

    /**
     * The items with those of the keyed array added, by the class and the key.
     *
     * @param  array<string, list<array{TreeFile, ArrayItem}>>  $items
     * @param  string  $className
     * @param  TreeFile  $file
     * @param  Node|null  $argument
     * @return array<string, list<array{TreeFile, ArrayItem}>>
     */
    private static function withItems(array $items, string $className, TreeFile $file, Node|null $argument): array
    {
        $array = $argument instanceof Arg ? $argument->value : null;

        foreach ($array instanceof Array_ ? $array->items : [] as $item) {
            if ($item->key instanceof String_) {
                $items["{$className}::{$item->key->value}"][] = [
                    $file,
                    $item,
                ];
            }
        }

        return $items;
    }

    /**
     * The class the name stands for where it is written: the class around it for self and static, the one that class
     * extends for parent, and the full name of any other.
     */
    private static function classNameOf(Name $name, Node $at): string|null
    {
        $class = TreeMethod::classOf($at);

        return match ($name->toLowerString()) {
            'self', 'static' => $class?->namespacedName?->toString(),
            'parent' => $class instanceof Class_ && $class->extends !== null ? CodebaseTree::resolvedNameOf($class->extends) : null,
            default => CodebaseTree::resolvedNameOf($name),
        };
    }

    /**
     * The class whose constructor builds the class: itself, or the nearest above it that declares one; none outside the
     * tree.
     */
    private function declaringClassOf(string $className): string|null
    {
        if (! array_key_exists($className, $this->declaringClasses)) {
            $this->declaringClasses[$className] = $this->readDeclaringClassOf($className);
        }

        return $this->declaringClasses[$className];
    }

    /**
     * Walks up from the class to the one whose constructor builds it.
     */
    private function readDeclaringClassOf(string $className): string|null
    {
        $declaration = $this->tree->classDeclaration($className);

        while ($declaration instanceof Class_) {
            if ($declaration->getMethod(self::CONSTRUCTOR) !== null) {
                return $declaration->namespacedName?->toString();
            }

            $declaration = $declaration->extends === null ? null : $this->tree->classDeclaration(CodebaseTree::resolvedNameOf($declaration->extends));
        }

        return null;
    }
}
