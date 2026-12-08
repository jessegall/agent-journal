<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Models\Support\JournalBuilder;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\Exceptions\ScopeRefused;
use App\Support\Resolver\Scopes\ScopeSourceValidator;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Makes every resolver and builds the classes that take them: a resolver's private constructor is called by the
 * container with the inputs its maker gives by name, and a class's model resolver parameters are given their readers.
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
     * Builds a class: each model resolver parameter reads inside the class's #[Scoped] scopes, a parameter marked
     * #[Resolver] keeps the attribute's way, a model resolver with neither is refused, and the inputs fill the rest.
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
            Scoped::class,
            Bind::class,
            Load::class,
        ];

        return array_any($marks, static fn (string $mark) => $parameter->attributesImplementing($mark)->count() > 0);
    }

    /**
     * The model of the first resolver parameter that must find one record and finds none, asked without reading it;
     * none when each finds its record.
     *
     * @param  class-string  $class
     * @param  array<string, Resolver<mixed>>  $readers  the class's readers by parameter name
     * @return Option<class-string<Model>>
     */
    public static function missingRecordOf(string $class, array $readers): Option
    {
        $constructor = Reflector::of($class)->constructor();

        $parameters = $constructor->map(static fn (ReflectedMethod $made) => $made->parameters())->getOrElse([]);

        foreach ($parameters as $parameter) {
            $reader = $readers[$parameter->name()] ?? null;
            $isOneRecord = self::delegateNamedBy($parameter) === ModelResolver::ONE;

            if (self::hasMissingRecord($isOneRecord, $reader)) {
                return Some::create($reader::modelClass());
            }
        }

        return None::create();
    }

    /**
     * The name of the class's constructor parameter that reads one record of the model, or of a model that extends it;
     * none when the class reads no single record of it.
     *
     * @param  class-string  $class
     * @param  class-string<Model>  $model
     * @return Option<string>
     */
    public static function recordReaderOf(string $class, string $model): Option
    {
        $constructor = Reflector::of($class)->constructor();

        $parameters = $constructor->map(static fn (ReflectedMethod $made) => $made->parameters())->getOrElse([]);

        foreach ($parameters as $parameter) {
            $target = self::readerTargetOf($parameter);
            $readsOne = self::delegateNamedBy($parameter) === ModelResolver::ONE;

            if (self::canReadSourceModel($readsOne, $target, $model)) {
                return Some::create($parameter->name());
            }
        }

        return self::classLockReaderOf($class, $model);
    }

    /**
     * The name of the class lock that reads one record of the model, or of a model that extends it; none when the
     * class locks no record of it.
     *
     * @param  class-string  $class
     * @param  class-string<Model>  $model
     * @return Option<string>
     */
    private static function classLockReaderOf(string $class, string $model): Option
    {
        foreach (self::classLocksOf($class) as $lock) {
            if (self::locksModel($lock, $model)) {
                return Some::create(self::classLockName($lock));
            }
        }

        return None::create();
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function locksModel(Lock $lock, string $model): bool
    {
        return Reflector::matchesType($lock->resolverClass()::modelClass(), $model);
    }

    /**
     * The readers of the records the class locks with #[Lock] on itself, by the name recordReaderOf gives each.
     *
     * @param  class-string  $class
     * @return array<string, ModelResolver<mixed, Model>>
     */
    public static function classLocksFor(string $class, ResolverContext $context): array
    {
        $readers = [];

        foreach (self::classLocksOf($class) as $lock) {
            $readers[self::classLockName($lock)] = $lock->readerIn($context);
        }

        return $readers;
    }

    /**
     * @param  class-string  $class
     * @return list<Lock>
     */
    private static function classLocksOf(string $class): array
    {
        $locks = iterator_to_array(Reflector::of($class)->attributes(Lock::class), false);

        return array_values(array_filter($locks, static fn (Lock $lock): bool => $lock->isClassLock()));
    }

    private static function classLockName(Lock $lock): string
    {
        $resolver = $lock->resolverClass();

        return "locked {$resolver}";
    }

    /**
     * Checks the scopes a class declares for its resolvers before any of it runs: each against the target that reads
     * with it, and each entry value path against the values its entry can hold.
     *
     * @param  class-string  $class
     * @param  array<string, class-string>  $entries  the classes of the entry's values by name, such as command
     *
     * @throws ScopeRefused when a scope does not fit its target
     * @throws EntryValueRefused at the first path word the entry cannot hold
     */
    public static function checkScopes(string $class, array $entries): void
    {
        $declaration = Reflector::of($class);
        $constructor = $declaration->constructor();

        if ($constructor->isEmpty()) {
            return;
        }

        $scopes = ClassScopeDeclaration::of($declaration);

        foreach ($constructor->get()->parameters() as $parameter) {
            self::checkParameterScopes($parameter, $scopes, $entries);
        }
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
     * @param  array<string, class-string>  $entries
     */
    private static function checkParameterScopes(
        ReflectedParameter $parameter,
        ClassScopeDeclaration $scopes,
        array $entries,
    ): void {
        $target = self::readerTargetOf($parameter);

        if ($target->isDefined()) {
            $declared = $scopes->scopesFor($parameter, $target->get());
            $fitting = new ScopeTargetValidator($target->get())->validate($declared);
            new ScopeSourceValidator($entries)->validate($fitting);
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
     * @param  \App\Support\Resolver\Contracts\Resolver<*>|null  $reader
     *
     * @phpstan-assert-if-true =\App\Support\Resolver\ModelResolver<*, *> $reader
     */
    private static function hasMissingRecord(
        bool $isOneRecord,
        Resolver|null $reader = null,
    ): bool {
        return $isOneRecord && $reader instanceof ModelResolver && ! $reader->exists();
    }

    /**
     * @param  \PhpOption\Option<*>  $target
     */
    private static function canReadSourceModel(bool $isSingle, Option $target, string $model): bool
    {
        return $isSingle && $target->isDefined() && Reflector::matchesType($target->get()::modelClass(), $model);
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
