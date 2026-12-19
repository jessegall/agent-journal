<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Concerns\InspectsDeclaredAttributes;
use Closure;
use PropertyHookType;
use ReflectionProperty;

/**
 * One property of a reflected class as PHP declares it: its name, visibility, type, docblock, declaring class and
 * attributes, read once.
 */
final class ReflectedProperty
{
    use InspectsDeclaredAttributes;

    private readonly DeclarationAttributeCollection $declaredAttributes;

    /**
     * @var Option<DeclaredType>
     */
    private Option $type;

    /**
     * @param  ReflectionProperty  $property
     * @param  Closure(class-string): Reflector<object>  $reflectorOf  answers the Reflector of a declaring class
     */
    public function __construct(private readonly ReflectionProperty $property, private readonly Closure $reflectorOf)
    {
        $label = "property {$property->getDeclaringClass()->getName()}::\${$property->getName()}";

        $this->declaredAttributes = new DeclarationAttributeCollection(
            fn () => $property->getAttributes(),
            $label,
            new Some($this),
        );
    }

    /**
     * The name of the property.
     */
    public function name(): string
    {
        return $this->property->getName();
    }

    /**
     * Whether the property is public.
     */
    public function isPublic(): bool
    {
        return $this->property->isPublic();
    }

    /**
     * Whether the property is a public string property of each instance.
     */
    public function isPublicString(): bool
    {
        $isString = $this->namedType()->filter(static fn (string $type): bool => $type === 'string')->isDefined();

        return $this->isPublic() && ! $this->isStatic() && $isString;
    }

    /**
     * Whether the property is static.
     */
    public function isStatic(): bool
    {
        return $this->property->isStatic();
    }

    /**
     * Whether the property is readonly.
     */
    public function isReadOnly(): bool
    {
        return $this->property->isReadOnly();
    }

    /**
     * Whether the property is private.
     */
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

    /**
     * Whether the property can be read but not filled, through a get hook alone.
     */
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

    /**
     * Whether the property declares a set hook.
     */
    public function hasSetHook(): bool
    {
        return isset($this->property->getHooks()['set']);
    }

    /**
     * Whether the declaration gives the property a value.
     */
    public function hasDefault(): bool
    {
        return $this->property->hasDefaultValue();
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
     * @return bool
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
     * The documentation comment of the property, none when there is none.
     *
     * @return Option<string>
     */
    public function documentationComment(): Option
    {
        return Reflector::documentationOf($this->property->getDocComment());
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
     * The declared type of the property, none when it declares none.
     *
     * @param  ReflectionProperty  $property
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

    /**
     * The attributes the property carries.
     */
    private function declaredAttributes(): DeclarationAttributeCollection
    {
        return $this->declaredAttributes;
    }

    /**
     * Whether the property can be written, because it is stored or has a set hook.
     */
    private function canFillProperty(): bool
    {
        return ! $this->isVirtual() || $this->hasSetHook();
    }
}
