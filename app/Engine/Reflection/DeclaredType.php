<?php

declare(strict_types=1);

namespace App\Engine\Reflection;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Enums\TypeShape;
use App\Engine\Reflection\Exceptions\TypeNotNamed;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/**
 * A type as PHP declares it on a property, parameter or return: one name, nullable or not, or a union or intersection
 * of types, written the way PHP writes it.
 */
final readonly class DeclaredType
{
    public TypeShape $shape;

    /**
     * The type as PHP writes it, such as ?int, A&B or int|string.
     */
    public string $text;

    public bool $allowsNull;

    /**
     * The types a union or intersection joins; none for a named type.
     *
     * @var list<DeclaredType>
     */
    public array $members;

    /**
     * The one name of a named type; none for a union or an intersection.
     *
     * @var Option<string>
     */
    private Option $name;

    private bool $isBuiltin;

    public function __construct(ReflectionType $type)
    {
        $this->text = (string) $type;
        $this->allowsNull = $type->allowsNull();

        $this->shape = match (true) {
            $type instanceof ReflectionUnionType => TypeShape::Union,
            $type instanceof ReflectionIntersectionType => TypeShape::Intersection,
            default => TypeShape::Named,
        };

        $this->members = $this->memberTypes($type);

        $this->name = self::nameOf($type);
        $this->isBuiltin = $type instanceof ReflectionNamedType && $type->isBuiltin();
    }

    /**
     * The name of a type that names one class or one of PHP's own types; none for a union or an intersection.
     *
     * @param  ReflectionType  $type
     * @return Option<string>
     */
    private static function nameOf(ReflectionType $type): Option
    {
        if ($type instanceof ReflectionNamedType) {
            return new Some($type->getName());
        }

        return new None();
    }

    /**
     * Whether a value of this type could be the value: null where the type allows it, any member of a union, every
     * member of an intersection, a builtin by PHP's own test of it and a class by instanceof. Void and never accept
     * no value.
     */
    public function accepts(mixed $value): bool
    {
        if ($value === null) {
            return $this->allowsNull;
        }

        return match ($this->shape) {
            TypeShape::Union => array_any($this->members, fn (self $member) => $member->accepts($value)),
            TypeShape::Intersection => array_all($this->members, fn (self $member) => $member->accepts($value)),
            TypeShape::Named => $this->acceptsValue($value),
        };
    }

    /**
     * The classes the type names: its one class, or each class a union names; none of PHP's own types.
     *
     * @return list<string>
     */
    public function classNames(): array
    {
        if ($this->shape->is(TypeShape::Union)) {
            $memberNames = array_map(fn (self $member) => $member->classNames(), $this->members);

            return array_merge(...$memberNames);
        }

        if ($this->namesClass()) {
            return [
                $this->name->get(),
            ];
        }

        return [];
    }

    /**
     * The names of the types, every member of a union included.
     *
     * @return list<string>
     */
    public function names(): array
    {
        if ($this->shape->is(TypeShape::Union)) {
            $names = array_map(fn (self $member) => $member->names(), $this->members);

            return array_merge(...$names);
        }

        if ($this->isNamed()) {
            return [
                $this->name->get(),
            ];
        }

        return [];
    }

    /**
     * Whether it is void: what it types gives back nothing.
     */
    public function isVoid(): bool
    {
        return $this->isNamedAs('void');
    }

    /**
     * Whether the type is a single named type.
     */
    public function isNamed(): bool
    {
        return $this->shape->is(TypeShape::Named);
    }

    /**
     * Whether it names one class, interface or enum rather than one of PHP's own types or a union.
     */
    public function namesClass(): bool
    {
        return $this->isNamed() && ! $this->isBuiltin;
    }

    /**
     * The one name of a named type, without its leading ? for null, such as int or App\Models\User.
     *
     * @return string
     *
     * @throws TypeNotNamed
     */
    public function name(): string
    {
        return $this->name->getOrThrow(TypeNotNamed::for($this->text));
    }

    /**
     * The class or interface a named type that is not one of PHP's own types names.
     *
     * @return class-string
     *
     * @throws TypeNotNamed
     */
    public function className(): string
    {
        if ($this->isBuiltin()) {
            throw TypeNotNamed::for($this->text);
        }

        // PHP names a class or an interface for every named type that is not one of its own.
        /**
         * @var class-string $class
         */
        $class = $this->name();

        return $class;
    }

    /**
     * Whether it is one of PHP's own types, such as int, array or void, rather than a class.
     */
    public function isBuiltin(): bool
    {
        return $this->isBuiltin;
    }

    /**
     * Whether it is one of PHP's scalar types: int, float, string or bool.
     */
    public function isScalar(): bool
    {
        return $this->isNamed() && in_array($this->name(), ['int', 'float', 'string', 'bool'], true);
    }

    /**
     * Whether it is exactly this one name, as a named type.
     */
    public function isNamedAs(string $name): bool
    {
        return $this->name->isSameAs(new Some($name));
    }

    /**
     * Whether the value matches a built-in type of PHP.
     */
    private function isBuiltinMatch(mixed $value): bool
    {
        return match ($this->name()) {
            'mixed' => true,
            'int' => is_int($value),
            'float' => is_float($value) || is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            'true' => $value === true,
            'false' => $value === false,
            'array' => is_array($value),
            'iterable' => is_iterable($value),
            'object' => is_object($value),
            'callable' => is_callable($value),
            default => false,
        };
    }

    /**
     * The member types of a union or intersection, none for a single type.
     *
     * @param  ReflectionType  $type
     * @return list<DeclaredType>
     */
    private function memberTypes(ReflectionType $type): array
    {
        if ($this->hasSingleType($type)) {
            return [];
        }

        return array_values(array_map(fn (ReflectionType $member) => new self($member), $type->getTypes()));
    }

    /**
     * Whether the value matches the type.
     */
    private function acceptsValue(mixed $value): bool
    {
        if (! $this->isBuiltin()) {
            $class = $this->name();

            return $value instanceof $class;
        }

        return $this->isBuiltinMatch($value);
    }

    /**
     * Whether the reflected type is one type, not a union or an intersection.
     *
     * @param  ReflectionType  $type
     *
     * @phpstan-assert-if-false ReflectionUnionType|ReflectionIntersectionType $type
     *
     * @return bool
     */
    private function hasSingleType(ReflectionType $type): bool
    {
        return ! $type instanceof ReflectionUnionType && ! $type instanceof ReflectionIntersectionType;
    }
}
