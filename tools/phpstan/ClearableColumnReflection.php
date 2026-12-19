<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use DateTimeInterface;
use Override;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * A model column that reads as a ClearableOption and takes the plain value or an Option of it; a time column, named
 * `*_at`, also takes a time.
 */
final readonly class ClearableColumnReflection implements PropertyReflection
{
    public function __construct(
        private ClassReflection $class,
        private string $name,
        private Type $readableType,
    ) {}

    #[Override]
    public function getReadableType(): Type
    {
        return $this->readableType;
    }

    #[Override]
    public function getWritableType(): Type
    {
        $heldType = $this->readableType->getTemplateType(ClearableOption::class, 'T');
        $types = [$heldType, new GenericObjectType(Option::class, [$heldType])];

        if (str_ends_with($this->name, '_at')) {
            $types[] = new ObjectType(DateTimeInterface::class);
        }

        return TypeCombinator::union(...$types);
    }

    #[Override]
    public function canChangeTypeAfterAssignment(): bool
    {
        return false;
    }

    #[Override]
    public function isReadable(): bool
    {
        return true;
    }

    #[Override]
    public function isWritable(): bool
    {
        return true;
    }

    #[Override]
    public function getDeclaringClass(): ClassReflection
    {
        return $this->class;
    }

    #[Override]
    public function isStatic(): bool
    {
        return false;
    }

    #[Override]
    public function isPrivate(): bool
    {
        return false;
    }

    #[Override]
    public function isPublic(): bool
    {
        return true;
    }

    #[Override]
    public function getDocComment(): null
    {
        return null;
    }

    #[Override]
    public function isDeprecated(): TrinaryLogic
    {
        return TrinaryLogic::createNo();
    }

    #[Override]
    public function getDeprecatedDescription(): null
    {
        return null;
    }

    #[Override]
    public function isInternal(): TrinaryLogic
    {
        return TrinaryLogic::createNo();
    }
}
