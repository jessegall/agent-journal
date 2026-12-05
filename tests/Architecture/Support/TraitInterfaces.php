<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use ReflectionClass;
use ReflectionMethod;

final class TraitInterfaces
{
    /**
     * Interfaces implemented by every class that uses a trait and whose methods the trait implements.
     *
     * @param  list<string>  $classes
     * @return array<class-string, list<class-string>>
     */
    public static function requiredBy(array $classes): array
    {
        $interfacesByTrait = [];

        foreach ($classes as $class) {
            if (! class_exists($class)) {
                continue;
            }

            $type = new ReflectionClass($class);
            $interfaces = $type->getInterfaces();

            foreach (class_uses_recursive($type->getName()) as $trait) {
                $interfacesByTrait[$trait] = isset($interfacesByTrait[$trait])
                    ? array_intersect_key($interfacesByTrait[$trait], $interfaces)
                    : $interfaces;
            }
        }

        $required = [];

        foreach ($interfacesByTrait as $trait => $interfaces) {
            if (! trait_exists($trait)) {
                continue;
            }

            $reflection = new ReflectionClass($trait);
            $methods = self::declaredPublicMethods($reflection);
            $pairs = [];

            foreach ($interfaces as $interface) {
                if (array_intersect_key($methods, self::declaredPublicMethods($interface)) !== []) {
                    $pairs[] = $interface->getName();
                }
            }

            if ($pairs !== []) {
                $required[$trait] = $pairs;
            }
        }

        return $required;
    }

    /**
     * @param  ReflectionClass<object>  $type
     * @return array<string, true>
     */
    private static function declaredPublicMethods(ReflectionClass $type): array
    {
        $methods = [];

        foreach ($type->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isAbstract() && $type->isTrait()) {
                continue;
            }

            if ($method->getDeclaringClass()->getName() !== $type->getName()
                || $method->getFileName() !== $type->getFileName()
                || $method->getStartLine() < $type->getStartLine()
                || $method->getEndLine() > $type->getEndLine()) {
                continue;
            }

            $methods[strtolower($method->getName())] = true;
        }

        return $methods;
    }
}
