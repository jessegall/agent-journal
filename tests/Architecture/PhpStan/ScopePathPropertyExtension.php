<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PHPStan\Reflection\ExtendedPropertyReflection;
use PHPStan\Rules\Properties\ReadWritePropertiesExtension;

/**
 * Marks a resolver property as read for the type check when a scope of its class names it in an entry value path,
 * such as EntryValue('found.agent_id'): the journal reads it there, not the class's own code.
 */
final class ScopePathPropertyExtension implements ReadWritePropertiesExtension
{
    public function isAlwaysRead(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        $file = $property->getDeclaringClass()->getFileName();
        $code = $file === null ? '' : (string) file_get_contents($file);

        return str_contains($code, "EntryValue('{$propertyName}.") || str_contains($code, "Bind('{$propertyName}.");
    }

    public function isAlwaysWritten(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        return false;
    }

    public function isInitialized(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        return false;
    }
}
