<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\ReflectedMethod;
use App\Engine\Reflection\Reflector;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\CodeStyle\PublicMethodDeclarationScan;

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
        return $type->fileName()->map(
            fn (string $file) => array_fill_keys(
                array_column(
                    array_filter(
                        CodeValidatorRegistry::findings(PublicMethodDeclarationScan::class, [$file]),
                        fn (array $declaration) => $declaration['class'] === $type->name(),
                    ),
                    'method',
                ),
                true,
            ),
        )->getOrCall(fn () => array_fill_keys(
            array_map(
                fn (ReflectedMethod $method) => strtolower($method->name()),
                array_filter(
                    $type->methods(),
                    fn (ReflectedMethod $method) => $method->isPublic()
                        && $method->declaringClass()->name() === $type->name(),
                ),
            ),
            true,
        ));
    }
}
