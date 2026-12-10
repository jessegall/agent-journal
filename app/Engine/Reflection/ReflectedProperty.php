<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use PropertyHookType;
use ReflectionProperty;
use App\Engine\Reflection\DeclarationAttributeList;
use App\Engine\Reflection\DeclaredType;
use App\Engine\Reflection\DocumentationComment;
use App\Engine\Reflection\Reflector;

/**
 * One property of a reflected class as PHP declares it: its name, visibility, type, docblock, declaring class and
 * attributes, read once.
 *
 * @deprecated
 */
final class ReflectedProperty
{
    use InspectsDeclaredAttributes;

    private readonly DeclarationAttributeList $declaredAttributes;

    /**
     * @var Option<DeclaredType>
     */
    private Option $type;

    /**
     * @param  Closure(class-string): Reflector<object>  $reflectorOf  answers the Reflector of a declaring class
     */
    public function __construct(private readonly ReflectionProperty $property, private readonly Closure $reflectorOf)
    {
        $label = "property {$property->getDeclaringClass()->getName()}::\${$property->getName()}";
        $this->declaredAttributes = new DeclarationAttributeList(fn () => $property->getAttributes(), $label);
    }

    public function name(): string
    {
        return $this->property->getName();
    }

    public function isPublic(): bool
    {
        return $this->property->isPublic();
    }

    public function isStatic(): bool
    {
        return $this->property->isStatic();
    }

    public function isReadOnly(): bool
    {
        return $this->property->isReadOnly();
    }

    public function isPrivate(): bool
    {
        return $this->property->isPrivate();
    }

    /**
     * The property's current value on the object, read on every call, whatever its visibility.
     */
    public function readFrom(object $target): mixed
    {
        return $this->property->getValue($target);
    }

    /**
     * Whether the property holds a value on the object, its default included.
     */
    public function isInitializedOn(object $target): bool
    {
        return $this->property->isInitialized($target);
    }

    /**
     * Writes the value to the property on the object, on every call, whatever its visibility.
     */
    public function writeTo(object $target, mixed $value): void
    {
        $this->property->setValue($target, $value);
    }

    /**
     * A static property's current value, read on every call.
     */
    public function readStatic(): mixed
    {
        return $this->property->getValue();
    }

    /**
     * Writes the value to a static property, on every call.
     */
    public function writeStatic(mixed $value): void
    {
        $this->property->setValue(null, $value);
    }

    /**
     * Whether the property stores nothing: every read and write goes through its hooks.
     */
    public function isVirtual(): bool
    {
        return $this->property->isVirtual();
    }

    public function isReadOnlyView(): bool
    {
        if ($this->canFillProperty()) {
            return false;
        }

        $getter = $this->property->getHook(PropertyHookType::Get);

        return $getter !== null && ! $getter->returnsReference();
    }

    /**
     * Whether the property declares a set hook.
     */
    public function hasHooks(): bool
    {
        return $this->property->getHooks() !== [];
    }

    public function hasSetHook(): bool
    {
        return isset($this->property->getHooks()['set']);
    }

    /**
     * The value the declaration gives the property; null when it gives none.
     */
    public function defaultValue(): mixed
    {
        return $this->property->getDefaultValue();
    }

    /**
     * Marks the property of a lazy object as set, so reading it leaves the object uninitialized.
     */
    public function skipLazyInitialization(object $object): void
    {
        $this->property->skipLazyInitialization($object);
    }

    /**
     * Whether the property is declared in the constructor's parameters.
     */
    public function isPromoted(): bool
    {
        return $this->property->isPromoted();
    }

    /**
     * Whether the property carries the attribute.
     *
     * @param  class-string  $attribute
     */
    public function isMarkedWith(string $attribute): bool
    {
        return $this->property->getAttributes($attribute) !== [];
    }

    /**
     * The declared type; none for an untyped property.
     *
     * @return Option<DeclaredType>
     */
    public function type(): Option
    {
        return $this->type ??= self::typeOf($this->property);
    }

    /**
     * The single declared type's name, if the property declares a named type.
     *
     * @return Option<string>
     */
    public function namedType(): Option
    {
        return $this->type()->filter(fn (DeclaredType $type) => $type->isNamed())
            ->map(fn (DeclaredType $type) => $type->name());
    }

    /**
     * @return Option<string>
     */
    public function documentationComment(): Option
    {
        return DocumentationComment::of($this->property->getDocComment());
    }

    /**
     * The class that declares the property, which may be a parent of the class it was read from.
     *
     * @return Reflector<object>
     */
    public function declaringClass(): Reflector
    {
        return ($this->reflectorOf)($this->property->getDeclaringClass()->getName());
    }

    /**
     * @return Option<DeclaredType>
     */
    private static function typeOf(ReflectionProperty $property): Option
    {
        $type = $property->getType();

        if ($type === null) {
            return None::create();
        }

        return new Some(new DeclaredType($type));
    }

    private function declaredAttributes(): DeclarationAttributeList
    {
        return $this->declaredAttributes;
    }

    private function canFillProperty(): bool
    {
        return ! $this->isVirtual() || $this->hasSetHook();
    }
}
