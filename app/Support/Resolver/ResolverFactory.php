<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Resolvers\Contracts\TargetResolver;
use App\States\Engine\Enums\TypeShape;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\RecordsResolver;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use App\Support\Resolver\Exceptions\ScopeRefused;
use App\Support\Resolver\Scopes\ScopeSourceValidator;
use App\Support\Resolver\Scopes\ScopeTargetValidator;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Makes every resolver and builds the classes that take them: a resolver's private constructor is called by the
 * container with the inputs its maker gives by name, and a class's target-and-shape parameters are given their readers.
 */
final class ResolverFactory
{
    /**
     * The shapes that read one record, which an id scope reads through the target's by-id makers.
     */
    private const array SHAPES_BY_ID = [RecordResolver::class, OptionResolver::class];

    /**
     * For each result shape, the target's method that reads the records of a scope.
     */
    public const array METHODS_IN_SCOPE = [
        RecordResolver::class => 'oneInScope',
        OptionResolver::class => 'optionalInScope',
        CollectionResolver::class => 'manyInScope',
        PaginatorResolver::class => 'pageInScope',
    ];

    /**
     * Builds a class, giving each parameter typed as a target and a shape, such as ProjectFolderResolver &
     * CollectionResolver, the target's reader in that shape inside the class's #[Scoped] scopes; a parameter marked
     * #[Resolver] keeps the attribute's way, and a target with no shape is refused.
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
     * The reader of each constructor parameter of the class typed as a target and a shape, or marked #[Locked], by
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

        $declared = iterator_to_array($declaration->attributes(Scoped::class), false);
        $scopes = new ClassScopeDeclaration($declared);

        return self::readersOf($constructor->get(), $scopes, $context);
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

        $declared = iterator_to_array($declaration->attributes(Scoped::class), false);
        $scopes = new ClassScopeDeclaration($declared);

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
     * The record target an intersection type names: a model's target resolver, which reads in every shape.
     *
     * @return Option<class-string<TargetResolver<Model>>>
     */
    public static function targetOf(DeclaredType $type): Option
    {
        foreach (self::memberNamesOf($type) as $name) {
            if (Reflector::extendsType($name, TargetResolver::class)) {
                /**
                 * @var class-string<TargetResolver<Model>> $name extendsType has just checked it
                 */
                return Some::create($name);
            }
        }

        return None::create();
    }

    /**
     * The result shape an intersection type names.
     *
     * @return Option<string>
     */
    public static function shapeOf(DeclaredType $type): Option
    {
        $shapes = array_keys(self::METHODS_IN_SCOPE);

        foreach (self::memberNamesOf($type) as $name) {
            if (in_array($name, $shapes, true)) {
                return Some::create($name);
            }
        }

        return None::create();
    }

    /**
     * Whether the class is a model's target resolver, which reads nothing until it is given a shape; a complete
     * resolver that extends one, such as the signed-in user, is made whole instead.
     */
    public static function isTargetResolver(string $class): bool
    {
        $parent = Reflector::find($class)->flatMap(static fn (Reflector $declaration) => $declaration->parent());

        return $parent->isDefined() && $parent->get()->name() === ModelResolver::class;
    }

    /**
     * The reader of each parameter typed as a target and a shape, by parameter name.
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
     * The parameter's reader inside its scopes: the target's reader in the parameter's shape, or for a bare target
     * marked #[Locked] the target whose makers carry the scopes and the lock.
     *
     * @return Option<Resolver<mixed>>
     */
    private static function readerOf(
        ReflectedParameter $parameter,
        ClassScopeDeclaration $scopes,
        ResolverContext $context,
    ): Option {
        $isMarked = $parameter->attributes(ResolverAttribute::class)->first()->isDefined();
        $isLocked = $parameter->attributes(Locked::class)->first()->isDefined();
        $type = $parameter->type();

        if ($isMarked || $type->isEmpty()) {
            return None::create();
        }

        $declared = $type->get();
        $unshaped = ResolverInjectionRefused::notTargetAndShape($parameter->name());

        if ($declared->namesClass() && self::isTargetResolver($declared->name())) {
            if (! $isLocked) {
                throw $unshaped;
            }

            /**
             * @var class-string<ModelResolver<mixed> & TargetResolver<Model>> $bare isTargetResolver has just checked it
             */
            $bare = $declared->name();
            $options = $scopes->optionsFor($parameter, $bare, $context);

            return Some::create($bare::injected($options));
        }

        $target = self::targetOf($declared);

        if ($target->isEmpty()) {
            return None::create();
        }

        $shape = self::shapeOf($declared)->getOrThrow($unshaped);
        $options = $scopes->optionsFor($parameter, $target->get(), $context);

        return Some::create(self::readerInShape($target->get(), $shape, $options)->carrying($options));
    }

    /**
     * Whether the parameter is one the factory gives a reader: a target in a shape, or a bare target marked #[Locked].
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
        $declared = iterator_to_array($declaration->attributes(Scoped::class), false);
        $scopes = new ClassScopeDeclaration($declared);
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
     * The target a parameter reads, when the class is built with a reader for it: a target in a shape, or a bare
     * target; none for a parameter marked #[Resolver] or of any other type.
     *
     * @return Option<class-string<TargetResolver<Model>>>
     */
    private static function readerTargetOf(ReflectedParameter $parameter): Option
    {
        $isMarked = $parameter->attributes(ResolverAttribute::class)->first()->isDefined();
        $type = $parameter->type();

        if ($isMarked || $type->isEmpty()) {
            return None::create();
        }

        $declared = $type->get();

        if ($declared->namesClass() && self::isTargetResolver($declared->name())) {
            /**
             * @var class-string<TargetResolver<Model>> $bare isTargetResolver has just checked it
             */
            $bare = $declared->name();

            return Some::create($bare);
        }

        return self::targetOf($declared);
    }

    /**
     * @param  class-string<TargetResolver<Model>>  $target
     * @return RecordsResolver<mixed>
     */
    private static function readerInShape(string $target, string $shape, ReadRestriction $options): RecordsResolver
    {
        $id = $options->selectedId();

        if ($id->isDefined() && in_array($shape, self::SHAPES_BY_ID, true)) {
            return self::readerById($target, $shape, $id->get());
        }

        $everyRecord = self::everyRecord(...);

        return match ($shape) {
            RecordResolver::class => $target::oneInScope($everyRecord),
            OptionResolver::class => $target::optionalInScope($everyRecord),
            CollectionResolver::class => $target::manyInScope($everyRecord),
            PaginatorResolver::class => $target::pageInScope(self::requestedPage(), $everyRecord),
            default => throw ResolverInjectionRefused::shapeNotOffered($target, $shape),
        };
    }

    /**
     * The reader of the one record an id scope names: the target's own by-id maker, so a missing record is refused as
     * the target refuses a missing id.
     *
     * @param  class-string<TargetResolver<Model>>  $target
     * @return RecordsResolver<mixed>
     */
    private static function readerById(string $target, string $shape, string $id): RecordsResolver
    {
        $unoffered = ResolverInjectionRefused::shapeNotOffered($target, $shape);

        if (! Reflector::extendsType($target, ModelResolver::class)) {
            throw $unoffered;
        }

        $method = $shape === RecordResolver::class ? 'oneById' : 'optionalById';
        $reader = $target::__callStatic($method, [$id]);

        return $reader instanceof RecordsResolver ? $reader : throw $unoffered;
    }

    private static function requestedPage(): RecordPage
    {
        $request = Container::getInstance()->make(Request::class);

        return RecordPage::fromRequest($request);
    }

    /**
     * The scope that keeps every record the target gives.
     *
     * @param  JournalBuilder<Model>  $query
     */
    private static function everyRecord(JournalBuilder $query): void {}

    /**
     * The class names of a two-member intersection type; any other type names none.
     *
     * @return list<string>
     */
    private static function memberNamesOf(DeclaredType $type): array
    {
        if ($type->shape !== TypeShape::Intersection || count($type->members) !== 2) {
            return [];
        }

        return array_map(self::nameOf(...), $type->members);
    }

    private static function nameOf(DeclaredType $member): string
    {
        return $member->name();
    }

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
