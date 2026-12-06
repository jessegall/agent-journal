<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;

final class TraitInterfaceScan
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
            if (! Reflector::isExistingClass($class)) {
                continue;
            }

            $type = Reflector::of($class);
            $interfaces = array_map(fn (Reflector $interface) => $interface->name(), $type->interfaces());

            foreach ($type->allTraits() as $used) {
                $trait = $used->name();
                $interfacesByTrait[$trait] = isset($interfacesByTrait[$trait])
                    ? array_intersect($interfacesByTrait[$trait], $interfaces)
                    : $interfaces;
            }
        }

        $required = [];

        foreach ($interfacesByTrait as $trait => $interfaces) {
            $type = Reflector::of($trait);
            $methods = self::declaredPublicMethods($type);
            $pairs = [];

            foreach ($interfaces as $name) {
                $interface = Reflector::of($name);

                if (array_intersect_key($methods, self::declaredPublicMethods($interface)) !== []) {
                    $pairs[] = $name;
                }
            }

            if ($pairs !== []) {
                $required[$trait] = $pairs;
            }
        }

        return $required;
    }

    /**
     * @param  Reflector<object>  $type
     * @return array<string, true>
     */
    private static function declaredPublicMethods(Reflector $type): array
    {
        $methods = [];

        foreach ($type->methods() as $method) {
            if (! $method->isPublic() || ($method->isAbstract() && $type->isTrait())) {
                continue;
            }

            if ($method->declaringClass()->name() !== $type->name()
                || $method->fileName()->getOrElse('') !== $type->fileName()->getOrElse('')
                || $method->startLine() < $type->startLine()
                || $method->endLine() > $type->endLine()) {
                continue;
            }

            $methods[strtolower($method->name())] = true;
        }

        return $methods;
    }
}
