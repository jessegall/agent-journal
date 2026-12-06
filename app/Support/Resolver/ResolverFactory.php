<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Contracts\Resolver;
use Closure;
use Illuminate\Container\Container;
use PhpOption\Option;

/**
 * Makes every resolver: its private constructor is called by the container, with the inputs its maker gives by
 * name, each resolver a parameter's factory makes from those inputs, and every other parameter injected.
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
        $resolver = Reflector::of($class)->newInstanceWithoutConstructor();
        self::initialize($resolver, $inputs);

        return $resolver;
    }

    /**
     * @param  Resolver<mixed>  $resolver
     * @param  array<string, mixed>  $inputs
     */
    private static function callConstructor(Resolver $resolver, ReflectedMethod $constructor, array $inputs): void
    {
        $container = Container::getInstance();
        $fromFactories = self::resolversFromFactories($constructor, $inputs);
        $named = self::inputsNamedBy($constructor, $inputs);
        $call = $constructor->closureOn($resolver);

        $container->call($call, [...$named, ...$fromFactories]);
    }

    /**
     * The inputs the constructor takes itself; the others are for its factories only.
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
     * The resolvers the constructor's parameters make with their factory, by parameter name: a factory is called with the
     * inputs and with the resolvers made before it.
     *
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    private static function resolversFromFactories(ReflectedMethod $constructor, array $inputs): array
    {
        $fromFactories = [];

        foreach ($constructor->parameters() as $parameter) {
            $factory = self::factoryOf($parameter);

            if ($factory->isDefined()) {
                $known = [
                    ...$inputs,
                    ...$fromFactories,
                ];

                $fromFactories[$parameter->name()] = self::fromFactory($factory->get(), $known);
            }
        }

        return $fromFactories;
    }

    /**
     * What one factory makes: a list of several is a chain, anything else a single link.
     *
     * @param  Closure | class-string | list<Closure | class-string>  $factory
     * @param  array<string, mixed>  $known
     */
    public static function fromFactory(Closure|string|array $factory, array $known): mixed
    {
        if (! is_array($factory)) {
            return self::fromLink($factory, $known);
        }

        if (count($factory) === 1) {
            return self::fromLink($factory[0], $known);
        }

        return new ResolverChain($factory)->make($known);
    }

    /**
     * What one link makes from the values it is given by name: a resolver class is made with them, a closure or an
     * invokable class is called with them.
     *
     * @param  Closure | class-string  $link
     * @param  array<string, mixed>  $known
     */
    public static function fromLink(Closure|string $link, array $known): mixed
    {
        $container = Container::getInstance();

        if (self::isResolverClass($link)) {
            return self::make($link, $known);
        }

        return $container->call(self::callableOf($link), $known);
    }

    /**
     * Whether a link is a resolver class, made from the values rather than called.
     *
     * @phpstan-assert-if-true class-string<Resolver<mixed>> $link
     */
    public static function isResolverClass(Closure|string $link): bool
    {
        return is_string($link) && Reflector::extendsType($link, Resolver::class);
    }

    /**
     * A link that is not a resolver class as something to call: a closure as it is, an invokable class built by the
     * container.
     *
     * @param  Closure | class-string  $link
     */
    public static function callableOf(Closure|string $link): callable
    {
        if ($link instanceof Closure) {
            return $link;
        }

        return Container::getInstance()->make($link);
    }

    /**
     * Runs the constructor of a resolver made without one, such as a lazy ghost, with the inputs by name.
     *
     * @param  Resolver<mixed>  $resolver
     * @param  array<string, mixed>  $inputs
     */
    public static function initialize(Resolver $resolver, array $inputs): void
    {
        $constructor = Reflector::of($resolver)->constructor();

        if ($constructor->isDefined()) {
            self::callConstructor($resolver, $constructor->get(), $inputs);
        }
    }

    /**
     * @return Option<Closure | class-string | list<Closure | class-string>>
     */
    private static function factoryOf(ReflectedParameter $parameter): Option
    {
        $attribute = $parameter->attributes(ResolverAttribute::class)->first();

        return $attribute->flatMap(static fn (ResolverAttribute $marked) => Option::fromValue($marked->factory));
    }
}
