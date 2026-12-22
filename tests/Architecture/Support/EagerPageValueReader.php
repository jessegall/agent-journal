<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;

/**
 * Finds the values a page object sends that are worked out on every visit, also when a partial reload leaves them out.
 */
final class EagerPageValueReader
{
    /**
     * The lazy types.
     */
    private const array LAZY_TYPES = [
        'ClosureLazy',
        'InertiaLazy',
        'InertiaDeferred',
        'OptionalProp',
        'DeferProp',
        'OnceProp',
        'MergeProp',
        'AlwaysProp',
        'LiveProp',
        'ScrollProp',
    ];

    /**
     * The sent values of the class that name no lazy type; none for a class that is no page.
     *
     * @param  Class_  $class
     * @return list<Param|Property>
     */
    public static function eagerValuesOf(Class_ $class): array
    {
        if (! self::isPage($class)) {
            return [];
        }

        $declared = [...self::promotedParameters($class), ...$class->getProperties()];

        return array_values(array_filter($declared, self::isEager(...)));
    }

    /**
     * A page object: the root one itself, or a class that extends it, a layout or another page.
     */
    private static function isPage(Class_ $class): bool
    {
        $parent = $class->extends?->getLast() ?? '';

        $isRoot = $class->name?->toString() === 'PageObject';

        return $isRoot || $parent === 'PageObject' || str_ends_with($parent, 'Layout') || str_ends_with($parent, 'Page');
    }

    /**
     * Whether the page sends the value and works it out at once.
     */
    private static function isEager(Param|Property $property): bool
    {
        return self::isSentValue($property) && ! self::isLazy($property->type);
    }

    /**
     * A public instance property the page sends: not static and not hidden from the browser.
     */
    private static function isSentValue(Param|Property $property): bool
    {
        $isStatic = $property instanceof Property && $property->isStatic();

        return $property->isPublic() && ! $isStatic && ! self::isHidden($property);
    }

    /**
     * @param  Param|Property  $property
     * @return bool
     */
    private static function isHidden(Param|Property $property): bool
    {
        foreach ($property->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Hidden') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Node|null  $type
     * @return bool
     */
    private static function isLazy(Node|null $type = null): bool
    {
        return array_intersect(self::membersOf($type), self::LAZY_TYPES) !== [];
    }

    /**
     * The type names a property's type is made of, by their short name; none for an untyped property.
     *
     * @param  Node|null  $type
     * @return list<string>
     */
    public static function membersOf(Node|null $type = null): array
    {
        return match (true) {
            $type instanceof UnionType => array_merge(...array_map(self::membersOf(...), $type->types)),
            $type instanceof NullableType => ['null', ...self::membersOf($type->type)],
            $type instanceof Name => [$type->getLast()],
            $type instanceof Identifier => [$type->toLowerString()],
            default => [],
        };
    }

    /**
     * @param  Class_  $class
     * @return list<Param>
     */
    private static function promotedParameters(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');

        if (! $constructor instanceof ClassMethod) {
            return [];
        }

        return array_values(array_filter($constructor->params, self::isPromoted(...)));
    }

    /**
     * @param  Param  $parameter
     * @return bool
     */
    private static function isPromoted(Param $parameter): bool
    {
        return $parameter->flags !== 0;
    }
}
