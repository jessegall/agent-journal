<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\Command;
use App\Bus\Results\HandlerResult;
use App\States\Engine\Enums\TypeShape;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\ProjectCode;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\ReflectedParameter;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use BackedEnum;
use Generator;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Contracts\PropertyMorphableData;

/**
 * What a command may carry and a handler may return: whole numbers, text, yes or no and
 * decimals, backed enums, their nullable forms, allowed values (final readonly classes the owner may name whose own
 * properties follow the same grammar), unions of allowed value classes, and lists of whole numbers, text, one enum or one allowed value.
 */
final readonly class CommandGrammar
{
    /**
     * The results of a handler that answers nothing or answers in parts, each of which the answer frame checks.
     */
    private const array REPLIED_IN_PIECES = [
        'void',
        Generator::class,
        HandlerResult::class,
    ];

    private const array SCALARS = [
        'int',
        'string',
        'bool',
        'float',
    ];

    private const string UNLISTED_ARRAY = 'is an array without a list<int>, list<string>, list of an enum or list of a value docblock';

    /**
     * @param  callable(string): bool  $canName  whether the command's owner may name a value class
     */
    public function __construct(private mixed $canName) {}

    /**
     * Why a property or a value's property falls outside the grammar, or null when every one fits.
     *
     * @param  class-string  $class
     * @param  list<string>  $seen  the value classes already walked, so a value holding itself ends
     */
    public function problemWithProperties(string $class, array $seen = []): string|null
    {
        foreach (Reflector::of($class)->declaredProperties() as $property) {
            if ($this->hasDeclaredReadOnlyView($property)) {
                continue;
            }

            if ($this->isNotPublicConstructorValue($property)) {
                return "{$property->name()} is not a public constructor property";
            }

            $problem = $this->problemWithType($property->type(), $property, [...$seen, $class]);

            if ($problem !== null) {
                return "{$property->name()} {$problem}";
            }
        }

        return null;
    }

    private function isConstructorValue(ReflectedProperty $property): bool
    {
        if ($property->isPromoted()) {
            return true;
        }

        $owner = $property->declaringClass();

        if ($this->hasNoCommandIdentity($owner, $property)) {
            return false;
        }

        foreach ($owner->constructor() as $constructor) {
            return array_any(
                $constructor->parameters(),
                fn (ReflectedParameter $parameter) => $parameter->name() === $property->name()
                    && $this->isIdentity($parameter->type()),
            );
        }

        return false;
    }

    /**
     * @param  Option<DeclaredType>  $type
     */
    private function isIdentity(Option $type): bool
    {
        return $type->filter($this->namesIdentity(...))->isDefined();
    }

    private function namesIdentity(DeclaredType $type): bool
    {
        return $type->namesClass() && Reflector::find($type->name())->filter(fn (Reflector $named) => $named->is(Identifiable::class))->isDefined();
    }

    /**
     * Why a handler method's declared return type falls outside the grammar, or null when it fits; an Option result
     * holds its command's declared result type, and a record is always allowed.
     */
    public function problemWithResult(ReflectedMethod $handle): string|null
    {
        $type = $handle->returnType();

        if ($type->filter(self::needsNoFurtherCheck(...))->isDefined()) {
            return null;
        }

        return $this->problemWithType($type, null, []);
    }

    /**
     * Whether a handler that answers with this type needs no further check: a reply in pieces, an option or a record.
     */
    private static function needsNoFurtherCheck(DeclaredType $type): bool
    {
        foreach (self::REPLIED_IN_PIECES as $name) {
            if ($type->isNamedAs($name)) {
                return true;
            }
        }

        return $type->isNamedAs(Option::class) || self::namesRecord($type);
    }

    /**
     * Whether the type is a record a handler may answer with: a model with an identity, which leaves the bus as that
     * identity and never as the model.
     */
    private static function namesRecord(DeclaredType $type): bool
    {
        if (! $type->isNamed()) {
            return false;
        }

        $name = $type->name();

        return Reflector::extendsType($name, Model::class) && Reflector::extendsType($name, Identifiable::class);
    }

    /**
     * @param  Option<DeclaredType>  $type
     * @param  list<string>  $seen
     */
    private function problemWithType(Option $type, ReflectedProperty|null $property, array $seen): string|null
    {
        if ($type->isEmpty()) {
            return 'has no declared type';
        }

        $declared = $type->get();

        if ($this->hasUnionProperty($property, $declared)) {
            return $this->problemWithValueUnion($declared, $seen);
        }

        if (! $declared->isNamed()) {
            return 'has no single declared type';
        }

        $name = $declared->name();

        if ($this->isScalarName($name)) {
            return null;
        }

        if ($this->isArrayName($name)) {
            return $this->problemWithList($property, $seen);
        }

        $enum = Reflector::find($name)->filter(fn (Reflector $type) => $type->isEnum());

        if ($enum->isDefined()) {
            if ($enum->get()->implements(BackedEnum::class)) {
                return null;
            }

            return "is the enum {$name}, which has no values";
        }

        if ($this->isContract($name)) {
            return $this->problemWithContract($name);
        }

        return $this->problemWithValue($name, $seen);
    }

    /**
     * @param  list<string>  $seen
     */
    private function problemWithValueUnion(DeclaredType $type, array $seen): string|null
    {
        foreach ($type->members as $member) {
            if (! $member->namesClass()) {
                return 'must name only allowed value classes in its union';
            }

            $problem = $this->problemWithValue($member->name(), $seen);

            if ($problem !== null) {
                return $problem;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $seen
     */
    private function problemWithList(ReflectedProperty|null $property, array $seen): string|null
    {
        if ($property === null) {
            return self::UNLISTED_ARRAY;
        }

        $documentation = $property->declaringClass()->constructor()
            ->flatMap(fn (ReflectedMethod $constructor) => $constructor->documentationComment())
            ->orElse($property->documentationComment())
            ->getOrElse('');

        $hasListType = preg_match(
            '/list<([A-Za-z\\\\]+)>(?:\|null)?\s+\$'.$property->name().'\b/',
            $documentation,
            $match,
        ) === 1;

        if (! $hasListType) {
            return self::UNLISTED_ARRAY;
        }

        $elementType = ltrim($match[1], '\\');

        if ($this->isBasicElementType($elementType)) {
            return null;
        }

        $class = $this->classNamed($elementType, $property);

        $item = Reflector::find($class);

        if ($item->filter(fn (Reflector $type) => $type->isEnum())->isDefined()) {
            if ($item->get()->implements(BackedEnum::class)) {
                return null;
            }

            return "is a list of the enum {$class}, which has no values";
        }

        if ($this->isContract($class)) {
            $problem = $this->problemWithContract($class);

            if ($problem === null) {
                return null;
            }

            return "is a list whose item {$problem}";
        }

        $problem = $this->problem($item, $class, $seen);

        if ($problem === null) {
            return null;
        }

        return "is a list whose item {$problem}";
    }

    /**
     * The class a docblock names: a full name as written, a short one through the file's imports, else in the
     * declaring class's namespace, as PHP itself would read it.
     */
    private function classNamed(string $elementType, ReflectedProperty $property): string
    {
        if ($this->isQualifiedType($elementType)) {
            return $elementType;
        }

        $class = $property->declaringClass();

        return self::importsOf($class->fileName()->getOrElse(''))[$elementType]
            ?? $class->namespaceName().'\\'.$elementType;
    }

    /**
     * The classes a file of the project's code imports, by the short name or alias they are used under, from the
     * process's one read of the file.
     *
     * @return array<string, string>
     */
    private static function importsOf(string $file): array
    {
        $code = ProjectCode::current();

        $source = $code->file($code->projectPathOf($file));

        preg_match_all(
            '/^use\s+([A-Za-z0-9_\\\\]+)(?:\s+as\s+([A-Za-z0-9_]+))?;/m',
            $source,
            $imports,
            PREG_SET_ORDER,
        );

        $byName = [];

        foreach ($imports as $import) {
            $byName[$import[2] ?? substr((string) strrchr('\\'.$import[1], '\\'), 1)] = $import[1];
        }

        return $byName;
    }

    /**
     * Whether the type is an interface of a Contracts namespace, which a command may carry without knowing the class
     * behind it, as long as its owner may name it.
     */
    private function isContract(string $name): bool
    {
        return str_contains($name, '\\Contracts\\')
            && Reflector::find($name)->filter(fn (Reflector $type) => $type->isInterface())->isDefined();
    }

    private function problemWithContract(string $name): string|null
    {
        if ($this->mayName($name)) {
            return null;
        }

        return "holds {$name}, which the owner neither owns nor requires";
    }

    /**
     * Whether the class is final, or the abstract base of a Data family that picks its final class from a property,
     * such as a node of a pane grid.
     *
     * @param  Reflector<object>  $declaration
     */
    private function isClosedValue(Reflector $declaration): bool
    {
        if ($declaration->isFinal()) {
            return true;
        }

        return $declaration->isAbstract() && $declaration->implements(PropertyMorphableData::class);
    }

    /**
     * @param  list<string>  $seen
     */
    private function problemWithValue(string $name, array $seen): string|null
    {
        $found = Reflector::find($name)->filter(fn (Reflector $type) => $type->isClass());

        if ($found->isEmpty()) {
            return "is typed {$name}, which is no class, enum or allowed type";
        }

        $declaration = $found->get();

        if (! $this->isClosedImmutableValue($declaration)) {
            return "holds {$name}, which is not a final readonly value";
        }

        if (! $this->mayName($name)) {
            return "holds {$name}, which the owner neither owns nor requires";
        }

        if ($this->hasSeenName($name, $seen)) {
            return null;
        }

        $problem = $this->problemWithProperties($declaration->name(), $seen);

        if ($problem === null) {
            return null;
        }

        return "holds {$name}, whose {$problem}";
    }

    /**
     * @param  Option<Reflector<object>>  $item
     * @param  list<string>  $seen
     */
    private function problem(Option $item, string $class, array $seen): string|null
    {
        if (! $item->filter(fn (Reflector $type) => $type->isClass())->isDefined()) {
            return "is typed {$class}, which is no class, enum or allowed type";
        }

        return $this->problemWithValue(
            $class,
            $seen,
        );
    }

    private function isQualifiedType(string $elementType): bool
    {
        return str_contains($elementType, '\\');
    }

    private function isBasicElementType(string $elementType): bool
    {
        return in_array($elementType, ['int', 'string'], true);
    }

    /** @param  array<array-key, mixed>  $seen */
    private function hasSeenName(string $name, array $seen): bool
    {
        return in_array($name, $seen, true);
    }

    private function hasDeclaredReadOnlyView(\App\Support\Reflection\ReflectedProperty $property): bool
    {
        return $property->isMarkedWith(PropertyForMorph::class) || $property->isReadOnlyView();
    }

    private function isNotPublicConstructorValue(\App\Support\Reflection\ReflectedProperty $property): bool
    {
        return ! $property->isPublic() || ! $this->isConstructorValue($property);
    }

    /** @param  \App\Support\Reflection\Reflector<*>  $owner */
    private function hasNoCommandIdentity(
        \App\Support\Reflection\Reflector $owner,
        \App\Support\Reflection\ReflectedProperty $property,
    ): bool
    {
        return ! $owner->implements(Command::class) || ! $this->isIdentity($property->type());
    }

    /** @phpstan-assert-if-true !=null $property */
    private function hasUnionProperty(
        \App\Support\Reflection\ReflectedProperty|null $property,
        \App\Support\Reflection\DeclaredType $declared,
    ): bool
    {
        return $property !== null && $declared->shape === TypeShape::Union;
    }

    private function mayName(string $name): bool
    {
        return ($this->canName)($name);
    }

    /** @param Reflector<object> $declaration */
    private function isClosedImmutableValue(Reflector $declaration): bool
    {
        return $this->isClosedValue($declaration) && $declaration->isImmutable();
    }

    private function isScalarName(string $name): bool
    {
        return in_array($name, self::SCALARS, true);
    }

    private function isArrayName(string $name): bool
    {
        return $name === 'array';
    }
}
