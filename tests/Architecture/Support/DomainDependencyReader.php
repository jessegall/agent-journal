<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads what a domain class writes in dependencies(), and which optional domains a class is marked for.
 */
final readonly class DomainDependencyReader
{
    /**
     * The method.
     */
    private const string METHOD = 'dependencies';

    /**
     * The required.
     */
    private const string REQUIRED = 'required';

    /**
     * The optional.
     */
    private const string OPTIONAL = 'optional';

    /**
     * Whether the class is the class of a domain.
     */
    public static function isDomain(ClassLike $class): bool
    {
        return $class instanceof Class_
            && $class->getMethod(self::METHOD) !== null
            && str_ends_with($class->name?->toString() ?? '', 'Domain');
    }

    /**
     * Where the domain class names each domain it requires.
     *
     * @param  ClassLike  $class
     * @return list<ClassConstFetch>
     */
    public static function requiredOf(ClassLike $class): array
    {
        return self::namedIn($class, self::REQUIRED);
    }

    /**
     * Where the domain class names each domain it has something extra for.
     *
     * @param  ClassLike  $class
     * @return list<ClassConstFetch>
     */
    public static function optionalOf(ClassLike $class): array
    {
        return self::namedIn($class, self::OPTIONAL);
    }

    /**
     * The optional domains the class is marked for, by the full names of their classes.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    public static function marksOf(ClassLike $class): array
    {
        $marks = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (self::fullNameOf($attribute->name) === RequiresOptionalDomain::class) {
                    array_push($marks, ...NodeIndex::findInstanceOf($attribute->args, ClassConstFetch::class));
                }
            }
        }

        return array_map(self::classNamedBy(...), $marks);
    }

    /**
     * The full name of the class a Name::class stands for; empty when it names none by itself.
     */
    public static function classNamedBy(ClassConstFetch $fetch): string
    {
        if ($fetch->class instanceof Name) {
            return self::fullNameOf($fetch->class);
        }

        return '';
    }

    /**
     * The full name a name in the code stands for.
     */
    public static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    /**
     * @param  ClassLike  $class
     * @param  string  $list
     * @return list<ClassConstFetch>
     */
    private static function namedIn(ClassLike $class, string $list): array
    {
        $method = $class->getMethod(self::METHOD);

        $lists = array_filter(
            NodeIndex::findInstanceOf($method ?? [], Arg::class),
            static fn (Arg $argument): bool => $argument->name?->toString() === $list,
        );

        return array_merge([], ...array_map(
            static fn (Arg $argument): array => NodeIndex::findInstanceOf($argument, ClassConstFetch::class),
            array_values($lists),
        ));
    }
}
