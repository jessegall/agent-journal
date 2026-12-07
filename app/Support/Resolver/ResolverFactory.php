<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Assert;
use App\Support\Resolver\Attributes\RecordCheck;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Attributes\When;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Exceptions\CheckedRecordNotRead;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\ScopedModelMissing;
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
     * Builds a class, giving each model resolver parameter, such as a ProjectFolderResolver that
     * resolves as a CollectionResolver, the resolver reading through that delegate inside the class's #[Scoped] scopes;
     * a parameter marked #[Resolver] keeps the attribute's way, and a model resolver with neither is refused.
     *
     * @template C of object
     *
     * @param  class-string<C>  $class
     * @return C
     */
    public static function build(string $class, ResolverContext $context): object
    {
        $readers = self::readersFor($class, $context);

        return Container::getInstance()->makeWith($class, $readers);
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
     * Whether the class may run: each record its #[Assert] and #[When] checks name is there inside the class's scopes.
     * A missing record of an #[Assert] is refused; a missing record of a #[When] answers no.
     *
     * @param  class-string  $class
     *
     * @throws ScopedModelMissing when a record an #[Assert] names is missing
     */
    public static function passesChecks(string $class, ResolverContext $context): bool
    {
        $declaration = Reflector::of($class);

        foreach (self::checksOf($declaration) as $check) {
            if (self::findsRecord($declaration, $check, $context)) {
                continue;
            }

            if ($check instanceof Assert) {
                throw ScopedModelMissing::for($check->model);
            }

            return false;
        }

        return true;
    }

    /**
     * The checks that hold for a class: its own, those of each class it extends and of each interface it implements.
     *
     * @param  Reflector<object>  $class
     * @return list<RecordCheck>
     */
    private static function checksOf(Reflector $class): array
    {
        $checks = [];

        foreach ([
            ...$class->lineage(),
            ...$class->interfaces(),
        ] as $type) {
            array_push($checks, ...$type->attributes(Assert::class), ...$type->attributes(When::class));
        }

        return $checks;
    }

    /**
     * Whether a record of the check's model is there, read as the class's own resolver of that model reads it and
     * inside the check's condition.
     *
     * @param  Reflector<object>  $class
     */
    private static function findsRecord(Reflector $class, RecordCheck $check, ResolverContext $context): bool
    {
        $scopes = ClassScopeDeclaration::of($class);

        foreach ($class->constructor()->map(static fn (ReflectedMethod $made) => $made->parameters())->getOrElse([]) as $parameter) {
            $target = self::readerTargetOf($parameter);

            if ($target->isEmpty() || ! is_a($target->get()::modelClass(), $check->model, true)) {
                continue;
            }

            $options = array_reduce(
                $check->scopes(),
                static fn (ModelResolverConfiguration $kept, Scope $scope) => $kept->withScope($scope),
                $scopes->optionsFor($parameter, $target->get(), $context),
            );

            $delegate = self::delegateWithin(ModelResolver::ONE, $options);

            return $target->get()::delegateTo($delegate)->carrying($options)->exists();
        }

        throw CheckedRecordNotRead::for($class->name(), $check->model);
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
            $target = self::readerTargetOf($parameter);

            if ($target->isDefined()) {
                $declared = $scopes->scopesFor($parameter, $target->get());
                $fitting = new ScopeTargetValidator($target->get())->validate($declared);
                new ScopeSourceValidator($entries)->validate($fitting);
            }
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
    private static function readersOf(ReflectedMethod $constructor, ClassScopeDeclaration $scopes, ResolverContext $context): array
    {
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
     * those parameters declare, with the values of the running entry: what a state's event method takes after its event.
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
        $readers = [];

        foreach ($parameters as $parameter) {
            $reader = self::readerOf($parameter, $scopes, $context);

            if ($reader->isDefined()) {
                $readers[$parameter->name()] = $reader->get();
            }
        }

        return $readers;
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

        if ($isMarked || $type->isEmpty()) {
            return None::create();
        }

        $declared = $type->get();

        if (! $declared->namesClass() || ! self::isTargetResolver($declared->name())) {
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
        if (! in_array($delegate, self::DELEGATES_BY_ID, true)) {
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
}
