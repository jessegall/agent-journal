<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Trait_;
use Tools\Refactoring\PHP\Support\Exceptions\BlankDefaultLeft;

/**
 * Checks that the blank-strings tool can follow a method to every place that calls it, so a change of its signature
 * reaches them all.
 */
final readonly class FollowedMethodChecker
{
    public function __construct(
        private CodebaseTree $tree,
        private TypeFamilyIndex $types,
        private MethodCallIndex $calls,
    ) {}

    /**
     * Refuses a method without a body, whose implementations share its signature, and one of a trait.
     *
     * @param  TreeMethod  $method
     *
     * @throws BlankDefaultLeft
     */
    public function assertOwnBody(TreeMethod $method): void
    {
        if ($method->class instanceof Interface_ || $method->method->stmts === null) {
            throw BlankDefaultLeft::because('a method without a body, whose implementations share its signature');
        }

        if ($method->class instanceof Trait_) {
            throw BlankDefaultLeft::because('a method of a trait, called through the classes that use it');
        }
    }

    /**
     * Refuses a method whose calls the tool cannot all follow: one that may be called on objects it cannot follow, one
     * that fills in a method of a type above its class, and one with a call or a callable it could not tie.
     *
     * @param  TreeMethod  $method
     *
     * @throws BlankDefaultLeft
     */
    public function assertFollowed(TreeMethod $method): void
    {
        if (! self::isFollowed($method)) {
            throw BlankDefaultLeft::because('a public method of a class that may be extended, or one called on objects the tool cannot follow');
        }

        $this->assertOwnSignature($method);

        $untied = $this->calls->untiedReasonOf($method->target());

        if ($untied !== null) {
            throw BlankDefaultLeft::because($untied);
        }
    }

    /**
     * Whether every call of the method names it with its class or on $this: a private method, or a static method or the
     * constructor of a class nothing extends.
     */
    public static function isFollowed(TreeMethod $method): bool
    {
        $isMadeOrStatic = $method->method->isStatic() || $method->isConstructor();

        return $method->method->isPrivate() || (self::isFinal($method->class) && $isMadeOrStatic);
    }

    /**
     * Whether nothing can extend the class.
     */
    public static function isFinal(ClassLike $class): bool
    {
        return $class instanceof Enum_ || ($class instanceof Class_ && $class->isFinal());
    }

    /**
     * Whether one of the attribute groups holds an attribute of the short name.
     *
     * @param  array<AttributeGroup>  $groups
     * @param  string  $name
     * @return bool
     */
    public static function hasAttribute(array $groups, string $name): bool
    {
        foreach ($groups as $group) {
            if (array_any($group->attrs, static fn (Attribute $attribute): bool => $attribute->name->getLast() === $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Refuses a file that names another class by the short name of one the tool writes.
     *
     * @param  TreeFile  $file
     * @param  list<class-string>  $classes
     * @return void
     *
     * @throws BlankDefaultLeft
     */
    public static function assertFreeNames(TreeFile $file, array $classes): void
    {
        $imports = $file->imports();

        foreach ($classes as $class) {
            $short = strtolower(ClassNameText::shortName($class));
            $imported = $imports[$short] ?? $class;

            if ($imported !== $class) {
                throw BlankDefaultLeft::because("{$file->path} names {$imported} by the short name of {$class}");
            }
        }
    }

    /**
     * Refuses a static method that fills in a method of a type above its class, which keeps the signature.
     *
     * @param  TreeMethod  $method
     *
     * @throws BlankDefaultLeft
     */
    private function assertOwnSignature(TreeMethod $method): void
    {
        $classMethod = $method->method;

        if ($classMethod->isPrivate() || $method->isConstructor()) {
            return;
        }

        $name = $classMethod->name->toString();

        if (self::hasAttribute($classMethod->attrGroups, 'Override')) {
            throw BlankDefaultLeft::because('it fills in a method of a type above its class');
        }

        foreach ($this->types->ancestorsOfDeclaration($method->class) as $ancestor) {
            if ($this->tree->methodOf($ancestor, $name) !== null) {
                throw BlankDefaultLeft::because("it fills in {$ancestor}::{$name}");
            }
        }
    }
}
