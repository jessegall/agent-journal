<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Resolver;
use Closure;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\Methods\AlwaysUsedMethodExtension;

/**
 * A private static method that a constructor parameter names as its #[Resolver(factory: ...)] is used: the resolver
 * factory calls it, which PHPStan cannot see in an attribute.
 */
final readonly class ResolverFactoryMethods implements AlwaysUsedMethodExtension
{
    public function isAlwaysUsed(MethodReflection $method): bool
    {
        if (! $method->isStatic() || ! $method->isPrivate()) {
            return false;
        }

        $class = $method->getDeclaringClass()->getName();

        return in_array($method->getName(), self::factoryNamesOf($class), true);
    }

    /**
     * @return list<string>
     */
    private static function factoryNamesOf(string $class): array
    {
        if (! Reflector::isExistingClass($class)) {
            return [];
        }

        $constructor = Reflector::of($class)->constructor();

        if ($constructor->isEmpty()) {
            return [];
        }

        $names = [];

        foreach ($constructor->get()->parameters() as $parameter) {
            $names = [...$names, ...self::factoryNamesIn($parameter)];
        }

        return $names;
    }

    /**
     * The names of the closures a parameter's factory holds: one, or each link of a chain.
     *
     * @return list<string>
     */
    private static function factoryNamesIn(ReflectedParameter $parameter): array
    {
        $attribute = $parameter->attributes(Resolver::class)->first();
        $factory = $attribute->map(static fn (Resolver $marked) => $marked->factory)->getOrElse(null);
        $links = is_array($factory) ? $factory : [$factory];
        $closures = array_filter($links, static fn (mixed $link) => $link instanceof Closure);

        return array_values(array_map(Reflector::functionNameOf(...), $closures));
    }
}
