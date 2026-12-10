<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Resolve;
use App\Deprecated\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Exceptions\ResolverInjectionRefused;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ClassScopeDeclaration;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ModelResolverConfiguration;

/**
 * Makes every resolver and builds the classes that take them: a resolver's private constructor is called by the
 * container with the inputs its maker gives by name, and a class's model resolver parameters are given their readers.
 *
 * @deprecated
 */
final class ResolverFactory
{
    /**
     * The delegates that read one record, which an id scope gives the id itself.
     */
    private const array DELEGATES_BY_ID = [
        OneResolver::class,
        OptionResolver::class,
    ];

    /**
     * Builds a class: each model resolver parameter gets its reader, unnarrowed until the class narrows it where it
     * reads (doc 279), a parameter marked #[Resolver] keeps the attribute's way, and the inputs fill the rest.
     *
     * @template C of object
     *
     * @param  class-string<C>  $class
     * @param  array<string, mixed>  $inputs
     * @return C
     */
    public static function build(string $class, ResolverContext $context, array $inputs = []): object
    {
        $readers = self::readersFor($class, $context);

        $parameters = [
            ...$inputs,
            ...$readers,
        ];

        return Container::getInstance()->makeWith($class, $parameters);
    }

    /**
     * Whether the class is built with at least one model resolver.
     *
     * @param  class-string  $class
     */
    public static function hasReaders(string $class): bool
    {
        $constructor = Reflector::of($class)->constructor();

        return $constructor->isDefined() && array_any($constructor->get()->parameters(), self::isReaderParameter(...));
    }

    /**
     * The reader of each model resolver constructor parameter of the class with what it is marked, by
     * parameter name, for the container to build the class with; each reads inside its scopes in the running entry.
     *
     * @param  class-string  $class
     * @return array<string, Resolver<mixed>>
     */
    public static function readersFor(string $class, ResolverContext $context): array
    {
        $declaration = Reflector::of($class);
        $constructor = $declaration->constructor();

        if ($constructor->isEmpty()) {
            return [];
        }

        $scopes = ClassScopeDeclaration::of($declaration);

        return self::readersOf($constructor->get(), $scopes, $context);
    }

    /**
     * The container's way in for a resolver parameter of a class it builds itself: the reader its attributes and its
     * class's scopes mark, in an empty entry, so a scope that reads a value of the entry is refused.
     *
     * @return Resolver<mixed>
     */
    public static function forParameter(object $parameter): Resolver
    {
        $reflected = Reflector::containerParameter($parameter);
        $refusal = ResolverInjectionRefused::untypedParameter($reflected->name());
        $class = $reflected->declaringClassName()->getOrThrow($refusal);
        $scopes = ClassScopeDeclaration::of(Reflector::of($class));
        $reader = self::readerOf($reflected, $scopes, ResolverContext::of([]));

        return $reader->getOrThrow($refusal);
    }

    /**
     * Whether the parameter carries a resolver attribute beside its lock, so its reader is built whole.
     */
    public static function hasReaderAttributes(ReflectedParameter $parameter): bool
    {
        $marks = [
            Resolve::class,
            Load::class,
        ];

        return array_any($marks, static fn (string $mark) => $parameter->attributesImplementing($mark)->count() > 0);
    }

    /**
     * Whether the class is a model's target resolver, which reads nothing until it is given a delegate; a complete
     * resolver that extends one, such as the signed-in user, is made whole instead.
     */
    public static function isTargetResolver(string $class): bool
    {
        $parent = Reflector::find($class)->flatMap(static fn (Reflector $declaration) => $declaration->parent());

        return $parent->isDefined() && $parent->get()->name() === ModelResolver::class;
    }

    /**
     * The reader of each model resolver parameter, by parameter name.
     *
     * @return array<string, Resolver<mixed>>
     */
    private static function readersOf(
        ReflectedMethod $constructor,
        ClassScopeDeclaration $scopes,
        ResolverContext $context,
    ): array {
        $readers = [];

        foreach ($constructor->parameters() as $parameter) {
            $reader = self::readerOf($parameter, $scopes, $context);

            if ($reader->isDefined()) {
                $readers[$parameter->name()] = $reader->get();
            }
        }

        return $readers;
    }

    /**
     * The parameter's reader inside its scopes: the target reading through the delegate its #[Resolve] names, one
     * record when it names none.
     *
     * @return Option<Resolver<mixed>>
     */
    private static function readerOf(
        ReflectedParameter $parameter,
        ClassScopeDeclaration $scopes,
        ResolverContext $context,
    ): Option {
        $target = self::readerTargetOf($parameter);

        if ($target->isEmpty()) {
            return None::create();
        }

        $options = $scopes->optionsFor($parameter, $target->get(), $context);

        $delegate = self::delegateWithin(self::delegateNamedBy($parameter), $options);

        return Some::create($target->get()::delegateTo($delegate)->carrying($options));
    }

    /**
     * The delegate the parameter reads through: what its #[Resolve] names, else one record.
     *
     * @return class-string<ModelResolverDelegate<mixed>>
     */
    public static function delegateNamedBy(ReflectedParameter $parameter): string
    {
        $named = $parameter->attributesImplementing(Resolve::class)->first();

        return $named->map(static fn (Resolve $resolve) => $resolve->delegate)->getOrElse(ModelResolver::ONE);
    }

    /**
     * Whether the parameter is one the factory gives a reader: a model resolver that is not marked #[Resolver].
     */
    public static function isReaderParameter(ReflectedParameter $parameter): bool
    {
        return self::readerTargetOf($parameter)->isDefined();
    }

    /**
     * The readers of a method's parameters after its first, by parameter name, inside the scopes its class declares and
     * those parameters declare, with the values of the running entry: what a state's event method takes after its
     * event.
     *
     * @param  class-string  $class
     * @return array<string, Resolver<mixed>>
     */
    public static function readersAfterFirst(string $class, string $method, ResolverContext $context): array
    {
        $declaration = Reflector::of($class);
        $scopes = ClassScopeDeclaration::of($declaration);
        $parameters = $declaration->method($method)->parameters();
        array_shift($parameters);

        return self::parameterReaders($parameters, $scopes, $context);
    }

    /**
     * The target a parameter reads, when the class is built with a reader for it: a model resolver; none for a
     * parameter marked #[Resolver] or of any other type.
     *
     * @return Option<class-string<ModelResolver<mixed, Model>>>
     */
    private static function readerTargetOf(ReflectedParameter $parameter): Option
    {
        $isMarked = $parameter->attributes(ResolverAttribute::class)->first()->isDefined();
        $type = $parameter->type();

        if (self::shouldSkipProperty($isMarked, $type)) {
            return None::create();
        }

        $declared = $type->get();

        if (self::hasNoTargetResolver($declared)) {
            return None::create();
        }

        /**
         * @var class-string<ModelResolver<mixed, Model>> $target isTargetResolver has just checked it
         */
        $target = $declared->name();

        return Some::create($target);
    }

    /**
     * The delegate selecting what the scopes keep: the record of the id an id scope names, so a missing one is
     * refused by that id, or else every record inside the scopes.
     *
     * @param  class-string<ModelResolverDelegate<mixed>>  $delegate
     * @return ModelResolverDelegate<mixed>
     */
    private static function delegateWithin(string $delegate, ModelResolverConfiguration $options): ModelResolverDelegate
    {
        if ($delegate === PaginatorResolver::class) {
            $page = $options->selectedPage();

            return PaginatorResolver::inScope(self::everyRecord(...))->onPage($page);
        }

        if (! self::usesIdBinding($delegate)) {
            return $delegate::inScope(self::everyRecord(...));
        }

        $id = $options->selectedId();

        if ($id->isDefined()) {
            return $delegate::byId($id->get());
        }

        return $delegate::inScope(self::everyRecord(...));
    }

    /**
     * The scope that keeps every record the target gives.
     *
     * @param  JournalBuilder<Model>  $query
     */
    private static function everyRecord(JournalBuilder $query): void {}

    /**
     * Makes a resolver outside any running entry: its model resolver parameters read inside their scopes, which take
     * no value from an entry, and the inputs fill the rest.
     *
     * @template R of Resolver<mixed>
     *
     * @param  class-string<R>  $class
     * @param  array<string, mixed>  $inputs
     * @return R
     */
    public static function make(string $class, array $inputs = []): Resolver
    {
        $resolver = Reflector::of($class)->newInstanceWithoutConstructor();
        $readers = self::readersFor($class, ResolverContext::of([]));

        self::initialize($resolver, [...$readers, ...$inputs]);

        return $resolver;
    }

    /**
     * @param  Resolver<mixed>  $resolver
     * @param  array<string, mixed>  $inputs
     */
    private static function callConstructor(Resolver $resolver, ReflectedMethod $constructor, array $inputs): void
    {
        $container = Container::getInstance();
        $named = self::inputsNamedBy($constructor, $inputs);
        $call = $constructor->closureOn($resolver);

        $container->call($call, $named);
    }

    /**
     * The inputs the constructor takes by name.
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
     * @param  list<ReflectedParameter>  $parameters
     * @return array<string, Resolver<mixed>>
     */
    private static function parameterReaders(
        array $parameters,
        ClassScopeDeclaration $scopes,
        ResolverContext $context,
    ): array {
        $readers = [];

        foreach ($parameters as $parameter) {
            $reader = self::readerOf($parameter, $scopes, $context);

            if ($reader->isDefined()) {
                $readers[$parameter->name()] = $reader->get();
            }
        }

        return $readers;
    }

    private static function usesIdBinding(string $delegate): bool
    {
        return in_array($delegate, self::DELEGATES_BY_ID, true);
    }

    /**
     * @param  \PhpOption\Option<*>  $type
     */
    private static function shouldSkipProperty(bool $isMarked, Option $type): bool
    {
        return $isMarked || $type->isEmpty();
    }

    private static function hasNoTargetResolver(DeclaredType $declared): bool
    {
        return ! $declared->namesClass() || ! self::isTargetResolver($declared->name());
    }
}
