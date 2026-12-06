<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PHPStan\Reflection\ClassMemberReflection;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\TrinaryLogic;
use PHPStan\Type\Type;

/**
 * One maker of a model resolver as PHPStan reads it: the resolver's scope method under the maker's name, public and
 * static, so a call on the class and a call on an instance both pass.
 */
final readonly class ResolverScopeMethod implements MethodReflection
{
    public function __construct(private string $name, private ExtendedMethodReflection $scopeMethod) {}

    public function getDeclaringClass(): ClassReflection
    {
        return $this->scopeMethod->getDeclaringClass();
    }

    public function isStatic(): bool
    {
        return true;
    }

    public function isPrivate(): bool
    {
        return false;
    }

    public function isPublic(): bool
    {
        return true;
    }

    public function getDocComment(): string|null
    {
        return $this->scopeMethod->getDocComment();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPrototype(): ClassMemberReflection
    {
        return $this;
    }

    /**
     * @return list<ParametersAcceptor>
     */
    public function getVariants(): array
    {
        return $this->scopeMethod->getVariants();
    }

    public function isDeprecated(): TrinaryLogic
    {
        return $this->scopeMethod->isDeprecated();
    }

    public function getDeprecatedDescription(): string|null
    {
        return $this->scopeMethod->getDeprecatedDescription();
    }

    public function isFinal(): TrinaryLogic
    {
        return $this->scopeMethod->isFinal();
    }

    public function isInternal(): TrinaryLogic
    {
        return $this->scopeMethod->isInternal();
    }

    public function getThrowType(): Type|null
    {
        return $this->scopeMethod->getThrowType();
    }

    public function hasSideEffects(): TrinaryLogic
    {
        return $this->scopeMethod->hasSideEffects();
    }
}
