<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use App\Engine\Options\ClearableOption;
use Override;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;

/**
 * Gives a documented column that reads as a ClearableOption what it takes when it is written. One doc line cannot say
 * both, and an editor takes two lines of one name for a property declared twice.
 */
final class ClearableColumnExtension implements PropertiesClassReflectionExtension
{
    /**
     * Whether the class documents the property as a ClearableOption.
     *
     * @param  ClassReflection  $classReflection
     * @param  string  $propertyName
     * @return bool
     */
    #[Override]
    public function hasProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        $type = ($classReflection->getPropertyTags()[$propertyName] ?? null)?->getReadableType();

        return $type !== null && $type->getObjectClassNames() === [ClearableOption::class];
    }

    /**
     * The column with the type it reads as and the one it takes.
     *
     * @param  ClassReflection  $classReflection
     * @param  string  $propertyName
     * @return PropertyReflection
     */
    #[Override]
    public function getProperty(ClassReflection $classReflection, string $propertyName): PropertyReflection
    {
        $readableType = $classReflection->getPropertyTags()[$propertyName]->getReadableType();

        assert($readableType !== null);

        return new ClearableColumnReflection($classReflection, $propertyName, $readableType);
    }
}
