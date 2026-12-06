<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Support\Resolver\ModelResolver;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;

/**
 * Gives PHPStan the makers of a model resolver: a call such as activeFor() is the resolver's own scopeActiveFor()
 * method, with its parameters and its exact return type, called on the class or on an instance. The @method lines of
 * a resolver are plain, for an editor, and say nothing of these types.
 */
final readonly class ResolverScopeMethodExtension implements MethodsClassReflectionExtension
{
    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        $scopeMethod = self::scopeMethodOf($methodName);

        return $classReflection->is(ModelResolver::class) && $classReflection->hasNativeMethod($scopeMethod);
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        $scopeMethod = self::scopeMethodOf($methodName);

        return new ResolverScopeMethod($methodName, $classReflection->getNativeMethod($scopeMethod));
    }

    private static function scopeMethodOf(string $methodName): string
    {
        return 'scope'.ucfirst($methodName);
    }
}
