<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Resolvers\Contracts\SubjectResolver;
use App\States\Engine\Enums\TypeShape;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Exceptions\ResolverInjectionRefused;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Makes every resolver and builds the classes that take them: a resolver's private constructor is called by the
 * container with the inputs its maker gives by name, and a class's subject-and-shape parameters are given their readers.
 */
final class ResolverFactory
{
    /**
     * For each result shape, the subject's method that reads the records of a scope.
     */
    public const array METHODS_IN_SCOPE = [
        RecordResolver::class => 'oneInScope',
        OptionResolver::class => 'optionalInScope',
        CollectionResolver::class => 'manyInScope',
        PaginatorResolver::class => 'pageInScope',
    ];

    /**
     * Builds a class through the container, giving each constructor parameter typed as a subject resolver and a result
     * shape, such as ProjectFolderResolver & CollectionResolver, the subject's reader in that shape. A parameter marked
     * #[Resolver] keeps the attribute's way, and a subject resolver with no shape is refused.
     *
     * @template C of object
     *
     * @param  class-string<C>  $class
     * @return C
     */
    public static function build(string $class): object
    {
        $readers = self::readersFor($class);

        return Container::getInstance()->makeWith($class, $readers);
    }

    /**
     * The reader of each constructor parameter of the class typed as a subject and a shape, by parameter name, for the
     * container to build the class with.
     *
     * @param  class-string  $class
     * @return array<string, Resolver<mixed>>
     */
    public static function readersFor(string $class): array
    {
        $constructor = Reflector::of($class)->constructor();

        return $constructor->map(self::readersOf(...))->getOrElse([]);
    }

    /**
     * The record subject an intersection type names: a model's subject resolver, which reads in every shape.
     *
     * @return Option<class-string<SubjectResolver<Model>>>
     */
    public static function subjectOf(DeclaredType $type): Option
    {
        foreach (self::memberNamesOf($type) as $name) {
            if (Reflector::extendsType($name, SubjectResolver::class)) {
                /**
                 * @var class-string<SubjectResolver<Model>> $name extendsType has just checked it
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
     * Whether the class is a model's subject resolver, which reads nothing until it is given a shape; a complete
     * resolver that extends one, such as the signed-in user, is made whole instead.
     */
    public static function isSubjectResolver(string $class): bool
    {
        $parent = Reflector::find($class)->flatMap(static fn (Reflector $declaration) => $declaration->parent());

        return $parent->isDefined() && $parent->get()->name() === ModelResolver::class;
    }

    /**
     * The reader of each parameter typed as a subject and a shape, by parameter name.
     *
     * @return array<string, Resolver<mixed>>
     */
    private static function readersOf(ReflectedMethod $constructor): array
    {
        $readers = [];

        foreach ($constructor->parameters() as $parameter) {
            $reader = self::readerOf($parameter);

            if ($reader->isDefined()) {
                $readers[$parameter->name()] = $reader->get();
            }
        }

        return $readers;
    }

    /**
     * The subject's reader in the parameter's shape, reading every record the subject gives until scopes restrict it.
     *
     * @return Option<Resolver<mixed>>
     */
    private static function readerOf(ReflectedParameter $parameter): Option
    {
        $isMarked = $parameter->attributes(ResolverAttribute::class)->first()->isDefined();
        $isLocked = $parameter->attributes(Locked::class)->first()->isDefined();
        $type = $parameter->type();

        if ($isMarked || $isLocked || $type->isEmpty()) {
            return None::create();
        }

        $declared = $type->get();
        $unshaped = ResolverInjectionRefused::notSubjectAndShape($parameter->name());

        if ($declared->namesClass() && self::isSubjectResolver($declared->name())) {
            throw $unshaped;
        }

        $subject = self::subjectOf($declared);

        if ($subject->isEmpty()) {
            return None::create();
        }

        $shape = self::shapeOf($declared)->getOrThrow($unshaped);

        return Some::create(self::readerInShape($subject->get(), $shape));
    }

    /**
     * @param  class-string<SubjectResolver<Model>>  $subject
     * @return Resolver<mixed>
     */
    private static function readerInShape(string $subject, string $shape): Resolver
    {
        $everyRecord = self::everyRecord(...);

        return match ($shape) {
            RecordResolver::class => $subject::oneInScope($everyRecord),
            OptionResolver::class => $subject::optionalInScope($everyRecord),
            CollectionResolver::class => $subject::manyInScope($everyRecord),
            PaginatorResolver::class => $subject::pageInScope(self::requestedPage(), $everyRecord),
            default => throw ResolverInjectionRefused::shapeNotOffered($subject, $shape),
        };
    }

    private static function requestedPage(): RecordPage
    {
        $request = Container::getInstance()->make(Request::class);

        return RecordPage::fromRequest($request);
    }

    /**
     * The scope that keeps every record the subject gives.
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
