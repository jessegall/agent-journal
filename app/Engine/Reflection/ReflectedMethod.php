<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use App\Engine\Reflection\Concerns\InspectsDeclaredType;
use Closure;
use ReflectionMethod;
use ReflectionParameter;

/**
 * One method of a reflected class as PHP reflects it for that class, inherited or its own: its name, visibility,
 * parameters, return type, docblock, declaring class and attributes, read once.
 */
final class ReflectedMethod
{
    use InspectsDeclaredAttributes;
    use InspectsDeclaredType;

    private DeclarationAttributeCollection $declaredAttributes;

    /**
     * @var list<ReflectedParameter>
     */
    private array $parameters;

    /**
     * @var Option<DeclaredType>
     */
    private Option $returnType;

    private readonly string $label;

    /**
     * @param  ReflectionMethod  $method
     * @param  Closure(class-string): Reflector<object>  $reflectorOf  answers the Reflector of a declaring class
     */
    public function __construct(private readonly ReflectionMethod $method, private readonly Closure $reflectorOf)
    {
        $this->label = "method {$method->getDeclaringClass()->getName()}::{$method->getName()}()";
    }

    /**
     * The name of the method.
     */
    public function name(): string
    {
        return $this->method->getName();
    }

    /**
     * Whether the method is public.
     */
    public function isPublic(): bool
    {
        return $this->method->isPublic();
    }

    /**
     * Whether the method is private.
     */
    public function isPrivate(): bool
    {
        return $this->method->isPrivate();
    }

    /**
     * Whether the method is protected.
     */
    public function isProtected(): bool
    {
        return $this->method->isProtected();
    }

    /**
     * Whether the method is static.
     */
    public function isStatic(): bool
    {
        return $this->method->isStatic();
    }

    /**
     * Whether the method is public and called on an instance, not statically.
     */
    public function isPublicInstance(): bool
    {
        return $this->method->isPublic() && ! $this->method->isStatic();
    }

    /**
     * Whether the method is abstract.
     */
    public function isAbstract(): bool
    {
        return $this->method->isAbstract();
    }

    /**
     * Whether the method is final.
     */
    public function isFinal(): bool
    {
        return $this->method->isFinal();
    }

    /**
     * Calls the method on the object with these arguments, on every call, whatever its visibility.
     */
    public function invokeOn(object $target, mixed ...$arguments): mixed
    {
        return $this->method->invoke($target, ...$arguments);
    }

    /**
     * The method as a closure bound to the object, whatever its visibility, for the container to call with what it
     * needs.
     */
    public function closureOn(object $target): Closure
    {
        return $this->method->getClosure($target);
    }

    /**
     * The parameters of the method, in order.
     *
     * @return list<ReflectedParameter>
     */
    public function parameters(): array
    {
        return $this->parameters ??= array_map(
            fn (ReflectionParameter $parameter) => new ReflectedParameter($parameter, $this->label),
            $this->method->getParameters(),
        );
    }

    /**
     * The class or interface the first parameter is typed on; none for no parameter, a builtin or a union type.
     *
     * @return Option<string>
     */
    public function firstParameterClass(): Option
    {
        return $this->firstParameterType()
            ->filter(fn (DeclaredType $type) => $type->namesClass())
            ->map(fn (DeclaredType $type) => $type->name());
    }

    /**
     * The number of parameters that must be passed.
     */
    public function requiredParameterCount(): int
    {
        return $this->method->getNumberOfRequiredParameters();
    }

    /**
     * The declared return type; none when the method declares none.
     *
     * @return Option<DeclaredType>
     */
    public function returnType(): Option
    {
        if ($this->hasReadReturnType()) {
            return $this->returnType;
        }

        $type = $this->method->getReturnType();

        $this->returnType = $this->declaredType(Option::fromValue($type));

        return $this->returnType;
    }

    /**
     * The documentation comment of the method, none when there is none.
     *
     * @return Option<string>
     */
    public function documentationComment(): Option
    {
        return Reflector::documentationOf($this->method->getDocComment());
    }

    /**
     * The line the method starts on in its file; 0 for one PHP declares.
     */
    public function startLine(): int
    {
        return (int) $this->method->getStartLine();
    }

    /**
     * The file that declares the method, which for a trait method is the trait's file; none for one PHP declares.
     *
     * @return Option<string>
     */
    public function fileName(): Option
    {
        $file = $this->method->getFileName();

        if ($file === false) {
            return None::create();
        }

        return new Some($file);
    }

    /**
     * The method this one overrides or implements, of a parent class or an interface; none for a method of its own.
     *
     * @return Option<ReflectedMethod>
     */
    public function prototype(): Option
    {
        if (! $this->method->hasPrototype()) {
            return None::create();
        }

        return new Some(new self($this->method->getPrototype(), $this->reflectorOf));
    }

    /**
     * The class that declares the method, which may be a parent of the class it was read from.
     *
     * @return Reflector<object>
     */
    public function declaringClass(): Reflector
    {
        return ($this->reflectorOf)($this->method->getDeclaringClass()->getName());
    }

    /**
     * The type of the first parameter, none when the method has no parameters.
     *
     * @return Option<DeclaredType>
     */
    private function firstParameterType(): Option
    {
        $parameters = $this->parameters();

        if (! $this->hasParameters($parameters)) {
            return None::create();
        }

        return $parameters[0]->type();
    }

    /**
     * The attributes the method carries.
     */
    private function declaredAttributes(): DeclarationAttributeCollection
    {
        $method = $this->method;

        return $this->declaredAttributes ??= new DeclarationAttributeCollection(
            static fn () => $method->getAttributes(),
            $this->label,
        );
    }

    /**
     * Whether there is at least one parameter.
     *
     * @param  array<array-key, mixed>  $parameters
     * @return bool
     *
     * @phpstan-assert-if-true !array{} $parameters
     */
    private function hasParameters(array $parameters): bool
    {
        return $parameters !== [];
    }

    /**
     * Whether the return type has been read.
     */
    private function hasReadReturnType(): bool
    {
        return isset($this->returnType);
    }
}
