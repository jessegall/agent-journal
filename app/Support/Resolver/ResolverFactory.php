<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use Closure;
use Illuminate\Container\Container;
use PhpOption\Option;

/**
 * Makes every resolver: its private constructor is called by the container, with the inputs its maker gives by
 * name, each resolver a parameter's initializer makes from those inputs, and every other parameter injected.
 */
final class ResolverFactory
{
    /**
     * @template R of Resolver<mixed>
     *
     * @param  class-string<R>  $class
     * @param  array<string, mixed>  $inputs
     * @return R
     */
    public static function make(string $class, array $inputs = []): Resolver
    {
        $type = Reflector::of($class);
        $resolver = $type->newInstanceWithoutConstructor();
        $constructor = $type->constructor();

        if ($constructor->isDefined()) {
            self::construct($resolver, $constructor->get(), $inputs);
        }

        return $resolver;
    }

    /**
     * @param  Resolver<mixed>  $resolver
     * @param  array<string, mixed>  $inputs
     */
    private static function construct(Resolver $resolver, ReflectedMethod $constructor, array $inputs): void
    {
        $container = Container::getInstance();
        $initialized = self::initializedResolvers($constructor, $inputs, $container);
        $named = self::inputsNamedBy($constructor, $inputs);
        $call = $constructor->closureOn($resolver);

        $container->call($call, [...$named, ...$initialized]);
    }

    /**
     * The inputs the constructor takes itself; the others are for its initializers only.
     *
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    private static function inputsNamedBy(ReflectedMethod $constructor, array $inputs): array
    {
        $names = array_map(static fn (ReflectedParameter $parameter) => $parameter->name(), $constructor->parameters());

        return array_intersect_key($inputs, array_flip($names));
    }

    /**
     * The resolvers the constructor's parameters make with their initializer from the inputs, by parameter name.
     *
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    private static function initializedResolvers(
        ReflectedMethod $constructor,
        array $inputs,
        Container $container,
    ): array {
        $initialized = [];

        foreach ($constructor->parameters() as $parameter) {
            $initializer = self::initializerOf($parameter);

            if ($initializer->isDefined()) {
                $initialized[$parameter->name()] = $container->call($initializer->get(), $inputs);
            }
        }

        return $initialized;
    }

    /**
     * @return Option<Closure>
     */
    private static function initializerOf(ReflectedParameter $parameter): Option
    {
        $attribute = $parameter->attributes(ResolverAttribute::class)->first();

        return $attribute->flatMap(static fn (ResolverAttribute $marked) => Option::fromValue($marked->initializer));
    }
}
