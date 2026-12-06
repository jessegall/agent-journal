<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use Closure;

/**
 * A factory of several links, such as [VisibleSkillSessionResolver::class, SkillStatusResolver::class]: the first link
 * is made from the inputs, each next one from the value the link before it resolves to, and the last, a resolver
 * class, is handed back as a lazy ghost, so nothing is read until it is resolved.
 */
final readonly class ResolverChain
{
    /**
     * @param  list<Closure | class-string>  $links
     */
    public function __construct(private array $links) {}

    /**
     * @param  array<string, mixed>  $inputs
     * @return Resolver<mixed>
     */
    public function make(array $inputs): Resolver
    {
        $last = array_last($this->links);

        if ($last === null || ! ResolverFactory::isResolverClass($last)) {
            throw ResolverInjectionRefused::chainEndsWithoutResolver();
        }

        return Reflector::of($last)->newLazyGhost(fn (Resolver $ghost) => $this->initialize($ghost, $last, $inputs));
    }

    /**
     * @param  Resolver<mixed>  $ghost
     * @param  class-string<Resolver<mixed>>  $last
     * @param  array<string, mixed>  $inputs
     */
    private function initialize(Resolver $ghost, string $last, array $inputs): void
    {
        $value = $this->valueBefore($inputs);
        $named = self::namedFor($last, $value);

        ResolverFactory::initialize($ghost, $named);
    }

    /**
     * The value every link but the last resolves to, one after another.
     *
     * @param  array<string, mixed>  $inputs
     */
    private function valueBefore(array $inputs): mixed
    {
        $earlier = array_slice($this->links, 0, -1);
        $value = self::resolved(ResolverFactory::fromLink($earlier[0], $inputs));

        foreach (array_slice($earlier, 1) as $link) {
            $value = self::nextValue($link, $value);
        }

        return $value;
    }

    /**
     * @param  Closure | class-string  $link
     */
    private static function nextValue(Closure|string $link, mixed $value): mixed
    {
        if (ResolverFactory::isResolverClass($link)) {
            $named = self::namedFor($link, $value);

            return self::resolved(ResolverFactory::fromLink($link, $named));
        }

        $callable = ResolverFactory::callableOf($link);

        return self::resolved($callable($value));
    }

    private static function resolved(mixed $made): mixed
    {
        if ($made instanceof Resolver) {
            return $made->resolve();
        }

        return $made;
    }

    /**
     * The value under the name of the resolver's constructor parameter whose type accepts it.
     *
     * @param  class-string<Resolver<mixed>>  $class
     * @return array<string, mixed>
     */
    private static function namedFor(string $class, mixed $value): array
    {
        $constructor = Reflector::of($class)->constructor();
        $parameters = $constructor->isDefined() ? $constructor->get()->parameters() : [];

        foreach ($parameters as $parameter) {
            if (self::takesValue($parameter, $value)) {
                return [$parameter->name() => $value];
            }
        }

        throw ResolverInjectionRefused::noParameterTakes($class, get_debug_type($value));
    }

    private static function takesValue(ReflectedParameter $parameter, mixed $value): bool
    {
        $isMarked = $parameter->attributes(ResolverAttribute::class)->first()->isDefined();
        $isLocked = $parameter->attributes(Locked::class)->first()->isDefined();

        if ($isMarked || $isLocked) {
            return false;
        }

        $type = $parameter->type();

        return $type->map(static fn (DeclaredType $declared) => $declared->accepts($value))->getOrElse(false);
    }
}
