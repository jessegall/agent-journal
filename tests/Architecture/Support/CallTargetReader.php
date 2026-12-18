<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the calls in a class whose method is known from the call alone: a new, a static call on a named class, and a
 * call on $this, each as Class::method with the method in small letters.
 */
final class CallTargetReader
{
    /**
     * The name of a constructor.
     */
    public const string CONSTRUCTOR = '__construct';

    /**
     * Each call in the class with the method it reaches.
     *
     * @param  ClassLike  $class
     * @return list<array{string, New_|StaticCall|MethodCall}>
     */
    public static function callsIn(ClassLike $class): array
    {
        $className = $class->namespacedName?->toString() ?? '';
        $found = [];

        foreach (NodeIndex::findInstanceOf($class, New_::class) as $new) {
            if ($new->class instanceof Name) {
                $found[] = [
                    self::classOf($new->class, $className).'::'.self::CONSTRUCTOR,
                    $new,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($class, StaticCall::class) as $call) {
            if ($call->class instanceof Name && $call->name instanceof Identifier) {
                $found[] = [
                    self::classOf($call->class, $className).'::'.$call->name->toLowerString(),
                    $call,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($class, MethodCall::class) as $call) {
            $isInstanceCall = $call->var instanceof Variable && $call->var->name === 'this';

            if ($isInstanceCall && $call->name instanceof Identifier) {
                $found[] = [
                    $className.'::'.$call->name->toLowerString(),
                    $call,
                ];
            }
        }

        return $found;
    }

    /**
     * The method of a class as a call names it, Class::method with the method in small letters.
     */
    public static function targetOf(string $className, string $method): string
    {
        return $className.'::'.strtolower($method);
    }

    /**
     * The class a name stands for, self and static for the class it is written in.
     */
    private static function classOf(Name $name, string $className): string
    {
        if (in_array($name->toLowerString(), ['self', 'static'], true)) {
            return $className;
        }

        return $name->getAttribute('resolvedName', $name)->toString();
    }
}
