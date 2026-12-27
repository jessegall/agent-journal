<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Trait_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The checks of a page and the requests in the code of a test or of a trait for tests.
 */
final readonly class TestCallReader
{
    /**
     * The calls that check what a page holds.
     */
    private const array PAGE_CHECKS = ['assertInertia', 'assertDialog'];

    /**
     * The calls of a test case that send a request.
     */
    private const array REQUESTS = [
        'call',
        'delete',
        'deleteJson',
        'get',
        'getJson',
        'json',
        'patch',
        'patchJson',
        'post',
        'postJson',
        'put',
        'putJson',
    ];

    /**
     * The calls that prepare the next request and give the test case back.
     */
    private const array PREPARATIONS = [
        'actingAs',
        'flushHeaders',
        'followingRedirects',
        'from',
        'withCookie',
        'withCookies',
        'withExceptionHandling',
        'withHeader',
        'withHeaders',
        'withoutExceptionHandling',
        'withSession',
        'withToken',
        'withUnencryptedCookie',
        'withUnencryptedCookies',
    ];

    /**
     * Whether the code checks a page.
     */
    public static function checksPage(Class_|ClassMethod $code): bool
    {
        return array_any(
            self::callsIn($code),
            static fn (MethodCall $call): bool => self::isOneOf($call, self::PAGE_CHECKS),
        );
    }

    /**
     * Whether the code sends a request through the test case.
     */
    public static function sendsRequest(Class_|ClassMethod $code): bool
    {
        foreach (self::callsIn($code) as $call) {
            if (self::isOneOf($call, self::REQUESTS) && self::startsAtTest($call->var)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The names of the methods the test calls on itself, each once.
     *
     * @return list<string>
     */
    public static function ownCallsIn(Class_ $test): array
    {
        $calls = array_filter(self::callsIn($test), static fn (MethodCall $call): bool => self::isTest($call->var));

        return array_values(array_unique(array_map(self::nameOf(...), $calls)));
    }

    /**
     * The traits the test uses, by full name.
     *
     * @return list<string>
     */
    public static function traitsOf(Class_ $test): array
    {
        $traits = [];

        foreach ($test->getTraitUses() as $use) {
            array_push($traits, ...array_map(static fn (Name $trait): string => $trait->toString(), $use->traits));
        }

        return $traits;
    }

    /**
     * The methods of the trait for which the question is answered with yes, by name.
     *
     * @param  Trait_  $trait
     * @param  callable(ClassMethod): bool  $question
     * @return list<string>
     */
    public static function methodsOf(Trait_ $trait, callable $question): array
    {
        $methods = array_filter($trait->getMethods(), $question);

        return array_values(array_map(static fn (ClassMethod $method): string => $method->name->toString(), $methods));
    }

    /**
     * The method calls in the code that name their method.
     *
     * @return list<MethodCall>
     */
    private static function callsIn(Class_|ClassMethod $code): array
    {
        $named = array_filter(
            NodeIndex::findInstanceOf($code, MethodCall::class),
            static fn (MethodCall $call): bool => $call->name instanceof Identifier,
        );

        return array_values($named);
    }

    /**
     * Whether the expression is the test case itself, or what a call that prepares a request gives back.
     */
    private static function startsAtTest(Expr $receiver): bool
    {
        $isNamedCall = $receiver instanceof MethodCall && $receiver->name instanceof Identifier;

        if ($isNamedCall && self::isOneOf($receiver, self::PREPARATIONS)) {
            return self::startsAtTest($receiver->var);
        }

        return self::isTest($receiver);
    }

    /**
     * Whether the expression is the test case itself.
     */
    private static function isTest(Expr $receiver): bool
    {
        return $receiver instanceof Variable && $receiver->name === 'this';
    }

    /**
     * Whether the call names one of the methods.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $names
     * @return bool
     */
    private static function isOneOf(MethodCall $call, array $names): bool
    {
        return in_array(self::nameOf($call), $names, true);
    }

    /**
     * The name of the called method.
     */
    private static function nameOf(MethodCall $call): string
    {
        return $call->name->toString();
    }
}
