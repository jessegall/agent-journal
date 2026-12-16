<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The requests a class sends through Laravel's HTTP client: a get, post, put, patch or delete whose chain starts at
 * the Http facade, at a property holding the client or a pending request, or at a method of the class that returns a
 * pending request, so a collection's put or a router's post is no request.
 */
final readonly class HttpRequestCallScan
{
    /**
     * The verbs.
     */
    private const array VERBS = [
        'get',
        'post',
        'put',
        'patch',
        'delete',
        'head',
    ];

    /**
     * The body verbs.
     */
    private const array BODY_VERBS = [
        'post',
        'put',
        'patch',
        'delete',
    ];

    /**
     * The client types.
     */
    private const array CLIENT_TYPES = [
        'Factory',
        'PendingRequest',
    ];

    /**
     * @param  ClassLike  $class
     * @return list<MethodCall>
     */
    public static function in(ClassLike $class): array
    {
        $clientProperties = self::clientPropertiesOf($class);
        $requestMakers = self::requestMakersOf($class);
        $requests = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, MethodCall::class) as $call) {
            $isVerb = in_array(self::verbOf($call), self::VERBS, true);

            if ($isVerb && self::startsAtClient($call->var, $clientProperties, $requestMakers)) {
                $requests[] = $call;
            }
        }

        return $requests;
    }

    /**
     * The body a request sends: its second argument, for a request method that takes one.
     */
    public static function bodyOf(MethodCall $request): Node\Expr|null
    {
        if (in_array(self::verbOf($request), self::BODY_VERBS, true)) {
            return $request->getArgs()[1]->value ?? null;
        }

        return null;
    }

    /**
     * @param  MethodCall  $call
     * @return string
     */
    private static function verbOf(MethodCall $call): string
    {
        if ($call->name instanceof Node\Identifier) {
            return strtolower($call->name->toString());
        }

        return '';
    }

    /**
     * Whether a request chain begins at the client: each link before the request method is walked back to its start.
     *
     * @param  Node\Expr  $link
     * @param  list<string>  $clientProperties
     * @param  list<string>  $requestMakers
     * @return bool
     */
    private static function startsAtClient(Node\Expr $link, array $clientProperties, array $requestMakers): bool
    {
        if ($link instanceof StaticCall) {
            return $link->class instanceof Node\Name && $link->class->getLast() === 'Http';
        }

        if ($link instanceof PropertyFetch) {
            return self::isCurrent($link->var) && in_array(self::nameOf($link->name), $clientProperties, true);
        }

        if (! $link instanceof MethodCall) {
            return false;
        }

        if (self::isCurrent($link->var)) {
            return in_array(self::nameOf($link->name), $requestMakers, true);
        }

        return self::startsAtClient($link->var, $clientProperties, $requestMakers);
    }

    /**
     * The names of the class's properties typed as the HTTP client or a pending request.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function clientPropertiesOf(ClassLike $class): array
    {
        $names = [];

        foreach ($class->getProperties() as $property) {
            if (self::isClientType($property->type)) {
                $names[] = $property->props[0]->name->toString();
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $isPromoted = $parameter->flags !== 0 && $parameter->var instanceof Variable;

            if ($isPromoted && is_string($parameter->var->name) && self::isClientType($parameter->type)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * The names of the class's methods that return a pending request.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function requestMakersOf(ClassLike $class): array
    {
        $makers = array_filter($class->getMethods(), fn (ClassMethod $method) => self::isClientType($method->returnType));

        return array_values(array_map(fn (ClassMethod $method) => $method->name->toString(), $makers));
    }

    /**
     * @param  Node|null  $type
     * @return bool
     */
    private static function isClientType(Node|null $type = null): bool
    {
        return $type instanceof Node\Name && in_array($type->getLast(), self::CLIENT_TYPES, true);
    }

    /**
     * @param  Node\Expr  $value
     * @return bool
     */
    private static function isCurrent(Node\Expr $value): bool
    {
        return $value instanceof Variable && $value->name === 'this';
    }

    /**
     * @param  Node  $name
     * @return string
     */
    private static function nameOf(Node $name): string
    {
        if ($name instanceof Node\Identifier) {
            return $name->toString();
        }

        return '';
    }
}
