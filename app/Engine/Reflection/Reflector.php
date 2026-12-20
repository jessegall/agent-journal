<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use App\Engine\Reflection\Exceptions\AttributeMissing;
use App\Engine\Reflection\Exceptions\ClassMissing;
use App\Engine\Reflection\Exceptions\MethodMissing;
use App\Engine\Reflection\Exceptions\ParameterNotNative;
use App\Engine\Reflection\Exceptions\PropertyMissing;
use Closure;
use Error;
use Generator;
use Illuminate\Container\Container;
use Override;
use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use Traversable;
use UnitEnum;

/**
 * What PHP declares about one class, interface, trait or enum, read once by the reflector cache.
 *
 * @template-covariant T of object
 */
final class Reflector implements InstanceComparator
{
    use ComparesInstances;
    use InspectsDeclaredAttributes;

    /**
     * The message of a load that failed because a type it names does not exist, with that type's name.
     */
    private const string MISSING_TYPE = '/^(?:Class|Interface|Trait|Enum) "([^"]+)" not found$/';

    /**
     * @var ReflectionClass<T>
     */
    private readonly ReflectionClass $type;

    private readonly DeclarationAttributeCollection $declaredAttributes;

    /**
     * @var list<ReflectedProperty>
     */
    private array $properties;

    /**
     * Each method requested, by its lowercase name.
     *
     * @var array<string, ReflectedMethod>
     */
    private array $methods = [];

    /**
     * @var Option<ReflectedMethod>
     */
    private Option $constructor;

    /**
     * @var list<ReflectedMethod>
     */
    private array $allMethods;

    /**
     * @var Option<Reflector<object>>
     */
    private Option $parent;

    /**
     * @var Option<string>
     */
    private Option $fileName;

    /**
     * @var list<ReflectedEnumCase>
     */
    private array $cases;

    /**
     * @var Option<string>
     */
    private Option $backingType;

    /**
     * @param  class-string<T>  $name
     */
    private function __construct(string $name)
    {
        $this->type = new ReflectionClass($name);

        $this->declaredAttributes = new DeclarationAttributeCollection(
            fn () => $this->type->getAttributes(),
            "class {$this->type->getName()}",
        );
    }

    /**
     * The Reflector of the target's type in the active application.
     *
     * @template U of object
     *
     * @param  class-string<U>|U  $target
     * @return self<U>
     *
     * @throws ClassMissing
     */
    public static function of(string|object $target): self
    {
        $name = is_object($target) ? $target::class : $target;
        $reflector = self::cache()->reflector($name, fn (string $canonical) => new self($canonical));

        /**
         * The cache answers the Reflector of exactly the type the name names, which is U.
         *
         * @var self<U> $reflector
         */
        return $reflector;
    }

    /**
     * The cache of Reflectors, taken from the container.
     */
    private static function cache(): ReflectorCache
    {
        return Container::getInstance()->make(ReflectorCache::class);
    }

    /**
     * Whether any autoloader can load a class, interface, trait or enum of this name; nothing is stored for a name that
     * does not load. A type whose parent, interface or trait no longer exists does not load either.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @return bool
     */
    public static function exists(string $name): bool
    {
        try {
            return self::isExistingClass($name) || interface_exists($name) || trait_exists($name);
        } catch (Error $failure) {
            if (self::isMissingType($failure)) {
                return false;
            }

            throw $failure;
        }
    }

    /**
     * The type that keeps a type of this name from loading: none for one that loads, the name itself when no autoloader
     * can find it, or the parent, interface or trait it names that does not exist.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public static function missingTypeOf(string $name): Option
    {
        try {
            $loads = self::isExistingClass($name) || interface_exists($name) || trait_exists($name);
        } catch (Error $failure) {
            return new Some(self::missingTypeIn($failure));
        }

        if ($loads) {
            return None::create();
        }

        return new Some($name);
    }

    /**
     * The type a failed load names as missing; the failure itself when it failed for another reason.
     */
    private static function missingTypeIn(Error $failure): string
    {
        $isMissingType = preg_match(self::MISSING_TYPE, $failure->getMessage(), $found) === 1;

        if (! $isMissingType) {
            throw $failure;
        }

        return $found[1];
    }

    /**
     * Whether loading a type failed because a type it names does not exist.
     */
    private static function isMissingType(Error $failure): bool
    {
        return preg_match(self::MISSING_TYPE, $failure->getMessage()) === 1;
    }

    /**
     * Whether a class, interface, trait or enum of this name can be loaded.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string $name
     *
     * @return bool
     */
    public static function isExistingClass(string $name): bool
    {
        return class_exists($name);
    }

    /**
     * The Reflector of the type a name names; none when no autoloader can load it, and nothing is stored for such a
     * name.
     *
     * @param  string  $name
     * @return Option<self<object>>
     */
    public static function find(string $name): Option
    {
        if (self::exists($name)) {
            return new Some(self::of($name));
        }

        return None::create();
    }

    /**
     * The value a closure captured under the name, such as the class a container binding builds; none when it captured
     * nothing of that name.
     *
     * @param  Closure  $closure
     * @param  string  $name
     * @return Option<mixed>
     */
    public static function capturedBy(Closure $closure, string $name): Option
    {
        $captured = new ReflectionFunction($closure)->getStaticVariables();

        if (self::hasCapturedVariable($name, $captured)) {
            return new Some($captured[$name]);
        }

        return None::create();
    }

    /**
     * The signature of the closure, its parameters and return type.
     */
    public static function closureSignature(Closure $closure): ReflectedClosure
    {
        $function = new ReflectionFunction($closure);
        $parameters = self::functionParameters($function);
        $return = $function->getReturnType();
        $type = None::create();

        if ($return !== null) {
            $type = Some::create(new DeclaredType($return));
        }

        return new ReflectedClosure($parameters, $type);
    }

    /**
     * The parameters of the function, in order.
     *
     * @param  ReflectionFunction  $function
     * @return list<ReflectedParameter>
     */
    private static function functionParameters(ReflectionFunction $function): array
    {
        $parameters = [];
        $method = $function->getName();

        foreach ($function->getParameters() as $parameter) {
            $parameters[] = new ReflectedParameter($parameter, $method);
        }

        return $parameters;
    }

    /**
     * The class a closure was made in, such as the resolver whose static method a first-class callable names; none
     * for a closure made outside a class.
     *
     * @param  Closure  $closure
     * @return Option<class-string>
     */
    public static function closureClass(Closure $closure): Option
    {
        $class = new ReflectionFunction($closure)->getClosureScopeClass();

        return Option::fromValue($class?->getName());
    }

    /**
     * Whether the closure's parameter at the position is declared to take an Option.
     */
    public static function acceptsOptionAt(Closure $closure, int $position): bool
    {
        $parameter = new ReflectionFunction($closure)->getParameters()[$position] ?? null;
        $type = $parameter?->getType();

        return $type !== null && str_contains((string) $type, Option::class);
    }

    /**
     * Where a closure is written, as its file and first line, such as /app/Listeners/Probe.php:12.
     */
    public static function locationOf(Closure $closure): string
    {
        $function = new ReflectionFunction($closure);

        return "{$function->getFileName()}:{$function->getStartLine()}";
    }

    /**
     * Whether two objects hold the same values in the public properties both declare, leaving out the dotted paths
     * given, such as start.origin.
     *
     * @param  object  $first
     * @param  object  $second
     * @param  list<string>  $leftOut
     * @return bool
     */
    public static function propertiesMatch(object $first, object $second, array $leftOut = []): bool
    {
        $secondClass = self::of($second);

        foreach (self::of($first)->properties() as $property) {
            if (! self::doesPropertyMatch($property, $secondClass, $first, $second, $leftOut)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the second object holds the same value in the property, or the property is not one both compare.
     *
     * @param  ReflectedProperty  $property
     * @param  self<object>  $secondClass
     * @param  object  $first
     * @param  object  $second
     * @param  list<string>  $leftOut
     * @return bool
     */
    private static function doesPropertyMatch(
        ReflectedProperty $property,
        self $secondClass,
        object $first,
        object $second,
        array $leftOut,
    ): bool {
        $name = $property->name();

        if (! self::isComparableProperty($property, $secondClass, $name, $leftOut)) {
            return true;
        }

        $secondProperty = $secondClass->property($name);

        return self::hasMatchingPropertyValues($property, $secondProperty, $first, $second, $leftOut);
    }

    /**
     * The process's ReflectorFactory, for code that has nothing to inject it into: a static method, a value object or
     * a test factory. A class the container builds takes the factory in its constructor instead.
     */
    public static function factory(): Contracts\ReflectorFactory
    {
        return new ReflectorFactory();
    }

    /**
     * The type's name as PHP declared it.
     *
     * @return class-string<T>
     */
    public function name(): string
    {
        return $this->type->getName();
    }

    /**
     * The name without its namespace.
     */
    public function shortName(): string
    {
        return $this->type->getShortName();
    }

    /**
     * The type's own docblock; none when it has none.
     *
     * @return Option<string>
     */
    public function documentationComment(): Option
    {
        return self::documentationOf($this->type->getDocComment());
    }

    /**
     * The line the declaration starts on in its file; 0 for a type PHP or an extension declares.
     */
    public function startLine(): int
    {
        return (int) $this->type->getStartLine();
    }

    /**
     * The namespace the type is declared in.
     */
    public function namespaceName(): string
    {
        return $this->type->getNamespaceName();
    }

    /**
     * The file that declares the type; none for a class PHP or an extension declares.
     *
     * @return Option<string>
     */
    public function fileName(): Option
    {
        if ($this->isFileNameLoaded()) {
            return $this->fileName;
        }

        $file = $this->type->getFileName();

        return $this->fileName = $this->sourceFileName($file);
    }

    /**
     * The documentation comment as reflection gives it; none when there is none.
     *
     * @param  string|false  $comment
     * @return Option<string>
     */
    public static function documentationOf(string|false $comment): Option
    {
        if ($comment === false) {
            return None::create();
        }

        return new Some($comment);
    }

    /**
     * Whether it is a class: not an interface, a trait or an enum.
     */
    public function isClass(): bool
    {
        return ! $this->isInterface() && ! $this->isTrait() && ! $this->isEnum();
    }

    /**
     * Whether it is this type or a subtype of it: the same class, a class that extends it, or one that implements it.
     *
     * @template S of object
     *
     * @param  class-string<S>  $type
     * @return bool
     *
     * @phpstan-assert-if-true self<S> $this
     */
    public function is(string $type): bool
    {
        return self::matchesType($this->name(), $type);
    }

    /**
     * Whether the value is an object of this type or of a subtype of it.
     *
     * @param  mixed  $value
     *
     * @phpstan-assert-if-true =T $value
     *
     * @return bool
     */
    public function isInstance(mixed $value): bool
    {
        return $value instanceof $this->type->name;
    }

    /**
     * The value as an object of this type; none when it is no such object.
     *
     * @param  mixed  $value
     * @return Option<T>
     */
    public function asInstance(mixed $value): Option
    {
        if ($this->isInstance($value)) {
            return new Some($value);
        }

        return None::create();
    }

    /**
     * Whether it extends or implements this type, as a strict subtype: the type itself is not its own subclass.
     *
     * @template S of object
     *
     * @param  class-string<S>  $type
     * @return bool
     *
     * @phpstan-assert-if-true self<S> $this
     */
    public function isSubclassOf(string $type): bool
    {
        return is_subclass_of($this->name(), $type);
    }

    /**
     * The parameter Laravel's container hands a contextual attribute, as the native parameter it is.
     *
     * @param  object  $parameter
     * @return ReflectedParameter
     *
     * @throws ParameterNotNative
     */
    public static function containerParameter(object $parameter): ReflectedParameter
    {
        if (! self::isReflectionParameter($parameter)) {
            throw ParameterNotNative::of($parameter);
        }

        $method = $parameter->getDeclaringFunction()->getName();

        return new ReflectedParameter($parameter, $method);
    }

    /**
     * Whether the named class exists and extends or implements the type, read from its name alone, for a name a
     * declaration or a scan hands over as plain text.
     *
     * @template S of object
     *
     * @param  string  $name
     * @param  class-string<S>  $type
     * @return bool
     *
     * @phpstan-assert-if-true class-string<S> $name
     */
    public static function isStrictSubtype(string $name, string $type): bool
    {
        return self::exists($name) && is_subclass_of($name, $type);
    }

    /**
     * Whether a name names the type or one of its subtypes.
     */
    public static function matchesType(string $name, string $type): bool
    {
        return self::exists($name) && is_a($name, $type, true);
    }

    /**
     * Whether it implements this interface, itself or through a parent or another interface.
     *
     * @template S of object
     *
     * @param  class-string<S>  $interface
     * @return bool
     *
     * @phpstan-assert-if-true self<S> $this
     */
    public function implements(string $interface): bool
    {
        return interface_exists($interface) && $this->type->implementsInterface($interface);
    }

    /**
     * Whether it, a class it extends or a trait any of them uses uses this trait.
     *
     * @param  class-string  $trait
     * @return bool
     */
    public function uses(string $trait): bool
    {
        return array_any($this->classAndParents(), $this->usesTrait(?, $trait));
    }

    /**
     * Whether the type is abstract.
     */
    public function isAbstract(): bool
    {
        return $this->type->isAbstract();
    }

    /**
     * Whether the type is an interface.
     */
    public function isInterface(): bool
    {
        return $this->type->isInterface();
    }

    /**
     * Whether the type is an enum.
     */
    public function isEnum(): bool
    {
        return $this->type->isEnum();
    }

    /**
     * Whether the type is a trait.
     */
    public function isTrait(): bool
    {
        return $this->type->isTrait();
    }

    /**
     * The scalar type a backed enum's cases carry, int or string; none for a pure enum or a class.
     *
     * @return Option<string>
     */
    public function backingType(): Option
    {
        if ($this->hasReadBackingType()) {
            return $this->backingType;
        }

        $name = $this->name();

        if (! self::hasEnumType($name)) {
            return $this->backingType = None::create();
        }

        $backing = new ReflectionEnum($name)->getBackingType();

        return $this->backingType = $this->backingTypeName(Option::fromValue($backing));
    }

    /**
     * An enum's cases in declaration order, each with its attributes; none for a class.
     *
     * @return list<ReflectedEnumCase>
     */
    public function cases(): array
    {
        $this->cases ??= self::casesOfType($this->name());

        return $this->cases;
    }

    /**
     * The cases of the enum of this name, none for a name that is no enum.
     *
     * @param  string  $name
     * @return list<ReflectedEnumCase>
     */
    private static function casesOfType(string $name): array
    {
        if (! self::hasEnumType($name)) {
            return [];
        }

        return self::enumCasesOf($name);
    }

    /**
     * The cases of the enum, in the order they are declared.
     *
     * @param  class-string<UnitEnum>  $name
     * @return list<ReflectedEnumCase>
     */
    private static function enumCasesOf(string $name): array
    {
        $cases = array_map(
            fn (ReflectionEnumUnitCase $case) => new ReflectedEnumCase($case),
            new ReflectionEnum($name)->getCases(),
        );

        return array_values($cases);
    }

    /**
     * Whether the type is final.
     */
    public function isFinal(): bool
    {
        return $this->type->isFinal();
    }

    /**
     * Whether the type is readonly.
     */
    public function isReadOnly(): bool
    {
        return $this->type->isReadOnly();
    }

    /**
     * Whether nothing of it changes once built: a readonly class, or a class whose own properties are all readonly, as
     * a Laravel Data class declares them over a base class that is not readonly.
     */
    public function isImmutable(): bool
    {
        if ($this->type->isReadOnly()) {
            return true;
        }

        return array_all(
            $this->declaredProperties(),
            fn (ReflectedProperty $property) => $property->isReadOnly() || $property->isReadOnlyView(),
        );
    }

    /**
     * Whether new can build it: a class that is not abstract, an interface, a trait or an enum, with a public
     * constructor or none.
     */
    public function isInstantiable(): bool
    {
        return $this->type->isInstantiable();
    }

    /**
     * A new object of the class with no constructor run, built on every call and never kept.
     *
     * @return T
     */
    public function newInstanceWithoutConstructor(): object
    {
        return $this->type->newInstanceWithoutConstructor();
    }

    /**
     * A new object of the class built through its constructor with these arguments, on every call and never kept.
     *
     * @param  mixed  ...$arguments
     * @return T
     */
    public function newInstance(mixed ...$arguments): object
    {
        return $this->type->newInstance(...$arguments);
    }

    /**
     * A new lazy ghost of the class that runs the initializer on first use, built on every call; neither the ghost nor
     * the initializer is stored.
     *
     * @param  callable(T): void  $initializer
     * @return T
     */
    public function newLazyGhost(callable $initializer): object
    {
        return $this->type->newLazyGhost($initializer);
    }

    /**
     * A new lazy ghost whose initializer runs only when a property its constructor promotes is first read; every other
     * property keeps its default without initializing the object.
     *
     * @param  callable(T): void  $initializer
     * @return T
     */
    public function newLazilyConstructed(callable $initializer): object
    {
        $ghost = $this->type->newLazyGhost($initializer);

        foreach ($this->properties() as $property) {
            if ($this->usesDeclaredPropertyType($property)) {
                continue;
            }

            $property->skipLazyInitialization($ghost);
        }

        return $ghost;
    }

    /**
     * Every property, its own and inherited, in the order PHP lists them.
     *
     * @return list<ReflectedProperty>
     */
    public function properties(): array
    {
        return $this->properties ??= array_map(
            fn (ReflectionProperty $property) => new ReflectedProperty($property, self::of(...)),
            $this->type->getProperties(),
        );
    }

    /**
     * The properties the class declares itself, without those of the classes it extends.
     *
     * @return list<ReflectedProperty>
     */
    public function declaredProperties(): array
    {
        $declared = array_filter(
            $this->properties(),
            fn (ReflectedProperty $property) => $property->declaringClass()->name() === $this->type->getName(),
        );

        return array_values($declared);
    }

    /**
     * Whether the type has a property of this name.
     */
    public function hasProperty(string $name): bool
    {
        return $this->type->hasProperty($name);
    }

    /**
     * The class that declares the constant of this name, its own or one up its lineage; none when no class does.
     *
     * @param  string  $name
     * @return Option<class-string>
     */
    public function declaringClassOfConstant(string $name): Option
    {
        $constant = $this->type->getReflectionConstant($name);

        if ($constant === false) {
            return None::create();
        }

        return Some::create($constant->getDeclaringClass()->getName());
    }

    /**
     * The property of this name, its own or inherited, read from the kept list.
     *
     * @param  string  $name
     * @return ReflectedProperty
     *
     * @throws PropertyMissing
     */
    public function property(string $name): ReflectedProperty
    {
        $property = array_find($this->properties(), fn (ReflectedProperty $candidate) => $candidate->name() === $name);

        if ($property === null) {
            throw PropertyMissing::on($this->name(), $name);
        }

        return $property;
    }

    /**
     * Whether the type declares or inherits a method of that name.
     */
    public function hasMethod(string $name): bool
    {
        return $this->type->hasMethod($name);
    }

    /**
     * Whether the type has a public method of that name that is called on an instance, not statically.
     */
    public function hasPublicInstanceMethod(string $name): bool
    {
        if (! $this->hasMethod($name)) {
            return false;
        }

        return $this->method($name)->isPublicInstance();
    }

    /**
     * Calls the named method on the target and answers what it returns.
     */
    public function invokeMethod(string $name, object $target, mixed ...$arguments): mixed
    {
        return $this->method($name)->invokeOn($target, ...$arguments);
    }

    /**
     * Every method, its own and inherited, in the order PHP lists them.
     *
     * @return list<ReflectedMethod>
     */
    public function methods(): array
    {
        return $this->allMethods ??= array_map(
            fn (ReflectionMethod $method) => $this->methods[strtolower($method->getName())]
                ??= self::reflectMethod($method),
            $this->type->getMethods(),
        );
    }

    /**
     * Streams the class's public instance methods, excluding its constructor, without retaining the descriptors.
     *
     * @return Generator<mixed, ReflectedMethod>
     */
    public function declaredPublicInstanceMethods(): Generator
    {
        $class = $this->name();

        foreach ($this->type->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (! $this->isDeclaredInstanceMethod($method, $class)) {
                continue;
            }

            yield self::reflectMethod($method);
        }
    }

    /**
     * The class it extends; none for a class that extends nothing, an interface, a trait or an enum.
     *
     * @return Option<Reflector<object>>
     */
    public function parent(): Option
    {
        if ($this->hasReadParent()) {
            return $this->parent;
        }

        $parent = $this->type->getParentClass();

        return $this->parent = $this->parentReflector($parent);
    }

    /**
     * This class and then each class it extends, nearest first, for a reader that walks the parents itself.
     *
     * @return list<Reflector<object>>
     */
    public function classAndParents(): array
    {
        return [$this, ...$this->parent()->map(fn (self $parent) => $parent->classAndParents())->getOrElse([])];
    }

    /**
     * This class or the nearest class it extends that carries the attribute; none when no class does.
     *
     * @param  class-string  $attribute
     * @return Option<Reflector<object>>
     */
    public function findClassWithAttribute(string $attribute): Option
    {
        $carrying = array_find(
            $this->classAndParents(),
            static fn (self $class): bool => $class->hasAttribute($attribute),
        );

        return Option::fromValue($carrying);
    }

    /**
     * The attribute of this class or of the nearest class it extends that carries one.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return A
     *
     * @throws AttributeMissing
     */
    public function inheritedAttribute(string $type): object
    {
        return $this->findClassWithAttribute($type)->getOrElse($this)->attribute($type);
    }

    /**
     * The attributes of exactly this class on it and on each class it extends, nearest first.
     *
     * @template A of object
     *
     * @param  class-string<A>  $type
     * @return list<A>
     */
    public function inheritedAttributes(string $type): array
    {
        $attributes = [];

        foreach ($this->classAndParents() as $class) {
            array_push($attributes, ...$class->attributes($type));
        }

        return $attributes;
    }

    /**
     * The names of every type it is: itself, each class it extends and each interface it implements, for a reader
     * that holds the other type only as a name.
     *
     * @return list<class-string>
     */
    public function typeNames(): array
    {
        $types = $this->classAndInterfaceTypes();

        return array_map(fn (self $type) => $type->name(), $types);
    }

    /**
     * Every interface it implements, itself or through a parent or another interface.
     *
     * @return list<Reflector<object>>
     */
    public function interfaces(): array
    {
        return array_map(self::of(?), $this->type->getInterfaceNames());
    }

    /**
     * Every trait the class uses: its own, its parents' and those its traits use, each once.
     *
     * @return list<Reflector<object>>
     */
    public function allTraits(): array
    {
        $traits = [];

        foreach ($this->classAndParents() as $type) {
            foreach ($type->traits() as $trait) {
                $traits[$trait->name()] = $trait;

                foreach ($trait->allTraits() as $used) {
                    $traits[$used->name()] = $used;
                }
            }
        }

        return array_values($traits);
    }

    /**
     * The traits the class itself uses, in the order it names them; not those of its parents or of other traits.
     *
     * @return list<Reflector<object>>
     */
    public function traits(): array
    {
        return array_map(self::of(?), $this->type->getTraitNames());
    }

    /**
     * The name of the class that declares the method, which may be a parent of this one.
     */
    public function declaringClassOf(string $method): string
    {
        return $this->method($method)->declaringClass()->name();
    }

    /**
     * The method of this name as PHP reflects it for this class: its own, an override, or the one it inherits.
     *
     * @param  string  $name
     * @return ReflectedMethod
     *
     * @throws MethodMissing
     */
    public function method(string $name): ReflectedMethod
    {
        if (! $this->hasMethod($name)) {
            throw MethodMissing::on($this->name(), $name);
        }

        return $this->methods[strtolower($name)] ??= self::reflectMethod($this->type->getMethod($name));
    }

    /**
     * The constructor, its own or inherited; none when no class in its line declares one.
     *
     * @return Option<ReflectedMethod>
     */
    public function constructor(): Option
    {
        if ($this->hasReadConstructor()) {
            return $this->constructor;
        }

        $constructor = $this->type->getConstructor();

        return $this->constructor = $this->constructorMethod(Option::fromValue($constructor));
    }

    /**
     * Reflects a method of the type.
     */
    private static function reflectMethod(ReflectionMethod $method): ReflectedMethod
    {
        return new ReflectedMethod($method, self::of(...));
    }

    /**
     * The attributes the type carries.
     */
    private function declaredAttributes(): DeclarationAttributeCollection
    {
        return $this->declaredAttributes;
    }

    /**
     * Whether two values are equal, comparing arrays and objects by what they hold and leaving out the paths given.
     *
     * @param  mixed  $first
     * @param  mixed  $second
     * @param  list<string>  $leftOut  the left-out paths inside these values
     * @return bool
     */
    private static function valuesMatch(mixed $first, mixed $second, array $leftOut): bool
    {
        if (self::areArrays($first, $second)) {
            return self::listsMatch($first, $second, $leftOut);
        }

        if (self::shouldCompareDirectly($first, $second)) {
            return $first === $second;
        }

        if (self::areTraversable($first, $second)) {
            return $first::class === $second::class
                && self::listsMatch(iterator_to_array($first), iterator_to_array($second), $leftOut);
        }

        // Public properties only, so state an object keeps for itself, such as a Data class's transform context, is
        // never part of the comparison.
        return $first::class === $second::class && self::propertiesMatch($first, $second, $leftOut);
    }

    /**
     * Whether two arrays hold equal values under equal keys, leaving out the paths given.
     *
     * @param  array<array-key, mixed>  $first
     * @param  array<array-key, mixed>  $second
     * @param  list<string>  $leftOut
     * @return bool
     */
    private static function listsMatch(array $first, array $second, array $leftOut): bool
    {
        if (self::haveDifferentKeys($first, $second)) {
            return false;
        }

        foreach ($first as $key => $value) {
            if (! self::valuesMatch($value, $second[$key], $leftOut)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The left-out paths below a property, without its name: start.origin below start is origin.
     *
     * @param  list<string>  $out
     * @param  string  $name
     * @return list<string>
     */
    private static function leftOutBelow(array $out, string $name): array
    {
        $prefix = "{$name}.";

        $below = array_filter($out, str_starts_with(?, $prefix));

        return array_values(array_map(fn (string $path) => substr($path, strlen($prefix)), $below));
    }

    /**
     * The Reflector of the parent class, none when there is none.
     *
     * @param  ReflectionClass<object>|false  $parent
     * @return Option<Reflector<object>>
     */
    private function parentReflector(ReflectionClass|false $parent): Option
    {
        if ($parent === false) {
            return None::create();
        }

        return new Some(self::of($parent->getName()));
    }

    /**
     * The constructor of the type, none when there is none.
     *
     * @param  Option<ReflectionMethod>  $constructor
     * @return Option<ReflectedMethod>
     */
    private function constructorMethod(Option $constructor = new None()): Option
    {
        if ($constructor->isEmpty()) {
            return None::create();
        }

        return new Some($this->method($constructor->get()->getName()));
    }

    /**
     * The file the type is declared in, none when PHP or an extension declares it.
     *
     * @param  string|false  $file
     * @return Option<string>
     */
    private function sourceFileName(string|false $file): Option
    {
        if ($file === false) {
            return None::create();
        }

        return new Some($file);
    }

    /**
     * The name of the scalar type that backs the enum, none when it has none.
     *
     * @param  Option<ReflectionNamedType>  $backing
     * @return Option<string>
     */
    private function backingTypeName(Option $backing = new None()): Option
    {
        if ($backing->isEmpty()) {
            return None::create();
        }

        return new Some((string) $backing->get());
    }

    /**
     * Whether the class uses the trait, directly or through a trait it uses.
     *
     * @param  self<object>  $class
     * @param  class-string  $trait
     * @return bool
     */
    private function usesTrait(self $class, string $trait): bool
    {
        return array_any(
            $class->traits(),
            fn (self $used) => strcasecmp($used->name(), $trait) === 0 || $used->uses($trait),
        );
    }

    /**
     * The class and interface types it extends or implements, itself included.
     *
     * @return list<Reflector<object>>
     */
    private function classAndInterfaceTypes(): array
    {
        return [...$this->classAndParents(), ...$this->interfaces()];
    }

    /**
     * Whether the property is public, not static, not left out, and public in the second class too.
     *
     * @param  ReflectedProperty  $property
     * @param  self<object>  $secondClass
     * @param  string  $name
     * @param  list<string>  $leftOut
     * @return bool
     */
    private static function isComparableProperty(
        ReflectedProperty $property,
        self $secondClass,
        string $name,
        array $leftOut,
    ): bool {
        return $property->isPublic()
            && ! $property->isStatic()
            && ! in_array($name, $leftOut, true)
            && $secondClass->hasProperty($name)
            && $secondClass->property($name)->isPublic();
    }

    /**
     * Whether the property holds equal values in both objects, leaving out the paths given.
     *
     * @param  ReflectedProperty  $property
     * @param  ReflectedProperty  $secondProperty
     * @param  object  $first
     * @param  object  $second
     * @param  list<string>  $leftOut
     * @return bool
     */
    private static function hasMatchingPropertyValues(
        ReflectedProperty $property,
        ReflectedProperty $secondProperty,
        object $first,
        object $second,
        array $leftOut,
    ): bool {
        $firstValue = $property->readFrom($first);
        $secondValue = $secondProperty->readFrom($second);
        $leftOutBelow = self::leftOutBelow($leftOut, $property->name());

        return self::valuesMatch($firstValue, $secondValue, $leftOutBelow);
    }

    /**
     * Whether the object is the native reflection of a parameter.
     *
     * @param  object  $parameter
     *
     * @phpstan-assert-if-true ReflectionParameter $parameter
     *
     * @phpstan-assert-if-false !\ReflectionParameter $parameter
     *
     * @return bool
     */
    private static function isReflectionParameter(object $parameter): bool
    {
        return $parameter instanceof ReflectionParameter;
    }

    /**
     * Whether the file name has been read.
     */
    private function isFileNameLoaded(): bool
    {
        return isset($this->fileName);
    }

    /**
     * Whether the backing type has been read.
     */
    private function hasReadBackingType(): bool
    {
        return isset($this->backingType);
    }

    /**
     * Whether the parent has been read.
     */
    private function hasReadParent(): bool
    {
        return isset($this->parent);
    }

    /**
     * Whether the constructor has been read.
     */
    private function hasReadConstructor(): bool
    {
        return isset($this->constructor);
    }

    /**
     * Whether the name is among the captured variables.
     *
     * @param  string  $name
     * @param  array<array-key, mixed>  $captured
     * @return bool
     */
    private static function hasCapturedVariable(string $name, array $captured): bool
    {
        return array_key_exists($name, $captured);
    }

    /**
     * Whether the name is an enum.
     *
     * @param  string  $name
     *
     * @phpstan-assert-if-true class-string<UnitEnum> $name
     *
     * @return bool
     */
    private static function hasEnumType(string $name): bool
    {
        return enum_exists($name);
    }

    /**
     * Whether the property takes its type from its declaration, being promoted or static.
     */
    private function usesDeclaredPropertyType(ReflectedProperty $property): bool
    {
        return $property->isPromoted() || $property->isStatic();
    }

    /**
     * Whether the method is declared by the class itself, is not static and is not the constructor.
     */
    private function isDeclaredInstanceMethod(ReflectionMethod $method, string $class): bool
    {
        $isDeclaredHere = $method->getDeclaringClass()->getName() === $class;

        return ! $method->isStatic() && ! $method->isConstructor() && $isDeclaredHere;
    }

    /**
     * Whether both values are arrays.
     *
     * @param  mixed  $first
     * @param  mixed  $second
     *
     * @phpstan-assert-if-true =array<array-key, mixed> $first
     * @phpstan-assert-if-true =array<array-key, mixed> $second
     *
     * @return bool
     */
    private static function areArrays(mixed $first, mixed $second): bool
    {
        return is_array($first) && is_array($second);
    }

    /**
     * Whether the values are compared with a plain comparison, being no objects or an enum.
     *
     * @param  mixed  $first
     * @param  mixed  $second
     *
     * @phpstan-assert-if-false =object $first
     * @phpstan-assert-if-false =object $second
     *
     * @return bool
     */
    private static function shouldCompareDirectly(mixed $first, mixed $second): bool
    {
        return ! is_object($first) || ! is_object($second) || $first instanceof UnitEnum;
    }

    /**
     * Whether both values can be walked as a sequence.
     *
     * @param  mixed  $first
     * @param  mixed  $second
     *
     * @phpstan-assert-if-true =\Traversable<array-key, mixed> $first
     * @phpstan-assert-if-true =\Traversable<array-key, mixed> $second
     *
     * @return bool
     */
    private static function areTraversable(mixed $first, mixed $second): bool
    {
        return $first instanceof Traversable && $second instanceof Traversable;
    }

    /**
     * Whether the two arrays have different keys.
     *
     * @param  array<array-key, mixed>  $first
     * @param  array<array-key, mixed>  $second
     * @return bool
     */
    private static function haveDifferentKeys(array $first, array $second): bool
    {
        return array_keys($first) !== array_keys($second);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->name() === $other->name();
    }
}
