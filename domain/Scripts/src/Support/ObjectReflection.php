<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Access\Contracts\OperationNameCatalogue;
use App\Access\Dtos\OperationKey;
use App\Support\Reflection\Contracts\ReflectorFactory;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Domain\Scripts\Attributes\ScriptMember;
use Domain\Scripts\Attributes\ScriptObject;
use Domain\Scripts\Dtos\ObjectDefinition;
use Domain\Scripts\Dtos\ObjectMember;
use Domain\Scripts\Dtos\ScriptContext;
use Domain\Scripts\Exceptions\ScriptDefinitionRefused;

final readonly class ObjectReflection
{
    public function __construct(private OperationNameCatalogue $operations, private ReflectorFactory $reflectors) {}

    /**
     * @param  class-string  $class
     */
    public function describe(string $class, string $owner): ObjectDefinition
    {
        if ($this->reflectors->make($class)->not()->isClass()) {
            throw ScriptDefinitionRefused::invalidObject($class);
        }

        $declaration = $this->reflectors->make($class);
        $key = $this->objectKey($class, $declaration);

        $members = $this->membersOf($class, $declaration);

        $contextParameter = $this->contextParameter($declaration);

        return new ObjectDefinition($key, $class, $owner, $contextParameter, $members);
    }

    private function member(string $class, ReflectedProperty $property, ScriptMember $member): ObjectMember
    {
        $isPlainBool = $property->type()
            ->filter(fn (DeclaredType $type) => $type->isNamedAs('bool') && ! $type->allowsNull)
            ->isDefined();

        if ($this->hasUnsupportedProperty($property, $isPlainBool, $member)) {
            throw ScriptDefinitionRefused::invalidMember($class, $property->name());
        }

        return new ObjectMember($member->name, $property->name(), new OperationKey($member->read));
    }

    /**
     * @param  Reflector<object>  $class
     */
    private function contextParameter(Reflector $class): string
    {
        if ($class->constructor()->isEmpty()) {
            throw ScriptDefinitionRefused::invalidObject($class->name());
        }

        $contexts = [];

        foreach ($class->constructor()->get()->parameters() as $parameter) {
            $named = $parameter->type()->filter(fn (DeclaredType $type) => $type->isNamed());

            if ($this->acceptsScriptContext($named)) {
                $contexts[] = $parameter->name();

                continue;
            }

            if ($this->needsUnsupportedParameter($parameter, $named)) {
                throw ScriptDefinitionRefused::invalidObject($class->name());
            }
        }

        if ($this->hasUnexpectedContextCount($contexts)) {
            throw ScriptDefinitionRefused::invalidObject($class->name());
        }

        return $contexts[0];
    }

    /**
     * @param  Reflector<object>  $declaration
     * @return array<string, ObjectMember>
     */
    private function membersOf(string $class, Reflector $declaration): array
    {
        $members = [];

        foreach ($declaration->properties() as $property) {
            $marks = $property->attributes(ScriptMember::class);

            $markCount = count($marks);
            $hasMarks = $markCount !== 0;

            if (! $hasMarks) {
                continue;
            }

            $hasOneMark = $markCount === 1;

            if (! $hasOneMark) {
                throw ScriptDefinitionRefused::invalidMember($class, $property->name());
            }

            $member = $this->member($class, $property, $marks->first()->get());
            $members[$member->name] = $member;
        }

        if (! $this->hasMembers($members)) {
            throw ScriptDefinitionRefused::invalidObject($class);
        }

        return $members;
    }

    /** @param Reflector<object> $declaration */
    private function objectKey(string $class, Reflector $declaration): string
    {
        $objects = $declaration->attributes(ScriptObject::class);

        if (! $declaration->isInstantiable()) {
            throw ScriptDefinitionRefused::invalidObject($class);
        }

        $hasOneObject = count($objects) === 1;

        if (! $hasOneObject) {
            throw ScriptDefinitionRefused::invalidObject($class);
        }

        $key = $objects->first()->get()->key;

        if (! $this->isObjectKey($key)) {
            throw ScriptDefinitionRefused::invalidObject($class);
        }

        return $key;
    }

    /** @param \PhpOption\Option<DeclaredType> $named */
    private function acceptsScriptContext(\PhpOption\Option $named): bool
    {
        return $named->filter(fn (DeclaredType $type) => $type->isNamedAs(ScriptContext::class) && ! $type->allowsNull)
            ->isDefined();
    }

    private function isObjectKey(string $key): bool
    {
        return preg_match('/^[a-z][a-z0-9_]*$/D', $key) === 1;
    }

    /**
     * @param  array<array-key, mixed>  $members
     *
     * @phpstan-assert-if-true !array{} $members
     */
    private function hasMembers(array $members): bool
    {
        return ! ($members === []);
    }

    /** @param  array<array-key, mixed>  $contexts */
    private function hasUnexpectedContextCount(array $contexts): bool
    {
        return count($contexts) !== 1;
    }

    private function hasUnsupportedProperty(
        \App\Support\Reflection\ReflectedProperty $property,
        bool $isPlainBool,
        \Domain\Scripts\Attributes\ScriptMember $member,
    ): bool
    {
        return ! $property->isPublic() || $property->isStatic() || ! $isPlainBool || $property->hasSetHook()
            || ! $this->operations->has($member->read);
    }

    /** @param  \PhpOption\Option<*>  $named */
    private function needsUnsupportedParameter(
        \App\Support\Reflection\ReflectedParameter $parameter,
        \PhpOption\Option $named,
    ): bool
    {
        return ! $parameter->isOptional()
            && ($named->isEmpty() || $named->get()->isBuiltin());
    }
}
