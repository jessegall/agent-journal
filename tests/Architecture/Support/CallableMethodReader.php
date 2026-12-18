<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;

/**
 * Reads which methods code hands on as a first-class callable, such as self::keep(...), whose signature the receiver
 * of the callable sets.
 */
final class CallableMethodReader
{
    /**
     * The names of the methods the calls hand on as a callable.
     *
     * @param  iterable<CallLike>  $calls
     * @return list<string>
     */
    public static function passedMethodsOf(iterable $calls): array
    {
        $names = [];

        foreach ($calls as $call) {
            $name = ($call instanceof MethodCall || $call instanceof StaticCall) && $call->isPartialFunctionApplication() ? $call->name : null;

            if ($name instanceof Identifier) {
                $names[] = $name->toString();
            }
        }

        return array_values(array_unique($names));
    }
}
