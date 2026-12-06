<?php

declare(strict_types=1);

namespace App\Support\Reflection;

use App\Support\Reflection\Concerns\ReadsDeclaredAttributes;
use App\Support\Reflection\Concerns\ReadsDeclaredType;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use ReflectionParameter;

/**
 * One parameter of a reflected method as PHP declares it: its name, position, type and attributes.
 */
final class ReflectedParameter
{
    use ReadsDeclaredAttributes;
    use ReadsDeclaredType;

    private readonly DeclarationAttributeList $declaredAttributes;

    /**
     * @var Option<DeclaredType>
     */
    private Option $type;

    public function __construct(private readonly ReflectionParameter $parameter, string $method)
    {
        $label = "parameter \${$parameter->getName()} of {$method}";
        $this->declaredAttributes = new DeclarationAttributeList(fn () => $parameter->getAttributes(), $label);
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

    public function name(): string
    {
        return $this->parameter->getName();
    }

    public function position(): int
    {
        return $this->parameter->getPosition();
    }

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

    public function isVariadic(): bool
    {
        return $this->parameter->isVariadic();
    }

    public function isPassedByReference(): bool
    {
        return $this->parameter->isPassedByReference();
    }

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
     * The constant the default names, its class written in full, so self::LIMIT reads Payload::LIMIT; none when the
     * default is no constant or there is none.
     *
     * @return Option<string>
     */
    public function defaultConstantName(): Option
    {
        if (! $this->hasDefaultValue() || ! $this->parameter->isDefaultValueConstant()) {
            return None::create();
        }

        $name = $this->parameter->getDefaultValueConstantName();
        $declaring = $this->parameter->getDeclaringClass();

        if ($name === null) {
            return None::create();
        }

        if ($declaring !== null && str_starts_with($name, 'self::')) {
            return new Some($declaring->getName().substr($name, 4));
        }

        return new Some($name);
    }

    /**
     * The declared type; none for an untyped parameter.
     *
     * @return Option<DeclaredType>
     */
    public function type(): Option
    {
        if (isset($this->type)) {
            return $this->type;
        }

        $type = $this->parameter->getType();

        return $this->type = $this->declaredType($type);
    }

    private function declaredAttributes(): DeclarationAttributeList
    {
        return $this->declaredAttributes;
    }
}
