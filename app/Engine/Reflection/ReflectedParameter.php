<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use App\Engine\Reflection\Concerns\InspectsDeclaredType;
use ReflectionParameter;

/**
 * One parameter of a reflected method as PHP declares it: its name, position, type and attributes.
 */
final class ReflectedParameter
{
    use InspectsDeclaredAttributes;
    use InspectsDeclaredType;

    private readonly DeclarationAttributeCollection $declaredAttributes;

    /**
     * @var Option<DeclaredType>
     */
    private Option $type;

    public function __construct(private readonly ReflectionParameter $parameter, string $method)
    {
        $label = "parameter \${$parameter->getName()} of {$method}";

        $this->declaredAttributes = new DeclarationAttributeCollection(
            fn () => $parameter->getAttributes(),
            $label,
        );
    }

    /**
     * The class whose method declares the parameter; none for a parameter of a function or a closure.
     *
     * @return Option<class-string>
     */
    public function declaringClassName(): Option
    {
        $class = $this->parameter->getDeclaringClass();

        if ($class === null) {
            return None::create();
        }

        return Some::create($class->getName());
    }

    /**
     * The name of the parameter.
     */
    public function name(): string
    {
        return $this->parameter->getName();
    }

    /**
     * The position of the parameter, counted from zero.
     */
    public function position(): int
    {
        return $this->parameter->getPosition();
    }

    /**
     * Whether the parameter may be left out.
     */
    public function isOptional(): bool
    {
        return $this->parameter->isOptional();
    }

    /**
     * Whether null may be passed, by its type or by a null default.
     */
    public function allowsNull(): bool
    {
        return $this->parameter->allowsNull();
    }

    /**
     * Whether the parameter takes any number of values.
     */
    public function isVariadic(): bool
    {
        return $this->parameter->isVariadic();
    }

    /**
     * Whether the parameter is passed by reference.
     */
    public function isPassedByReference(): bool
    {
        return $this->parameter->isPassedByReference();
    }

    /**
     * Whether the parameter declares a default value.
     */
    public function hasDefaultValue(): bool
    {
        return $this->parameter->isDefaultValueAvailable();
    }

    /**
     * The default value, evaluated as PHP evaluates it; read hasDefaultValue() first.
     */
    public function defaultValue(): mixed
    {
        return $this->parameter->getDefaultValue();
    }

    /**
     * The declared type; none for an untyped parameter.
     *
     * @return Option<DeclaredType>
     */
    public function type(): Option
    {
        if ($this->hasReadType()) {
            return $this->type;
        }

        $type = $this->parameter->getType();

        return $this->type = $this->declaredType(Option::fromValue($type));
    }

    /**
     * Whether the parameter is declared as an array, such as a list of ids.
     */
    public function isArray(): bool
    {
        return $this->type()
            ->map(static fn (DeclaredType $declared): string => $declared->name())
            ->isSameAs(Option::fromValue('array'));
    }

    /**
     * Whether the parameter is declared as a yes or no.
     */
    public function isBoolean(): bool
    {
        return $this->type()
            ->map(static fn (DeclaredType $declared): string => $declared->name())
            ->isSameAs(Option::fromValue('bool'));
    }

    /**
     * Whether the parameter is declared as a whole number.
     */
    public function isInteger(): bool
    {
        return $this->type()
            ->map(static fn (DeclaredType $declared): string => $declared->name())
            ->isSameAs(Option::fromValue('int'));
    }

    /**
     * The declared type's name when it is the given class or one of its subclasses; none for any other, a union or no type.
     *
     * @template TClass of object
     *
     * @param  class-string<TClass>  $class
     * @return Option<class-string<TClass>>
     */
    public function typeAssignableTo(string $class): Option
    {
        foreach ($this->type()->filter(static fn (DeclaredType $type): bool => $type->isNamed()) as $declared) {
            return self::classNamed($declared->name(), $class);
        }

        return new None();
    }

    /**
     * The name as a class of the given type; none when it names no such class.
     *
     * @template TClass of object
     *
     * @param  string  $name
     * @param  class-string<TClass>  $class
     * @return Option<class-string<TClass>>
     */
    private static function classNamed(string $name, string $class): Option
    {
        if (is_a($name, $class, true)) {
            return new Some($name);
        }

        return new None();
    }

    /**
     * The attributes the parameter carries.
     */
    private function declaredAttributes(): DeclarationAttributeCollection
    {
        return $this->declaredAttributes;
    }

    /**
     * Whether the type has been read.
     */
    private function hasReadType(): bool
    {
        return isset($this->type);
    }
}
