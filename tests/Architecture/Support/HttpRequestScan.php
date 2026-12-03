<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Every HTTP request a file sends: a get, post, put, patch, delete, head or send call on a chain that starts at the
 * HTTP client, a property or a method of the class typed as the client's Factory or PendingRequest, or the Http
 * facade. Each names the method it sits in, whether that method is private, how many requests the method sends, and
 * the variable the request's response is assigned to, if any.
 *
 * @implements FileScan<array{
 *     line: int,
 *     class: string,
 *     method: string,
 *     isPrivate: bool,
 *     requestCount: int,
 *     variable: string|null,
 * }>
 */
final readonly class HttpRequestScan implements FileScan
{
    private const array SEND_VERBS = ['get', 'post', 'put', 'patch', 'delete', 'head', 'send'];

    private const array THROW_VERBS = ['throw', 'throwif', 'throwunless'];

    private const array CLIENT_TYPES = [
        'Illuminate\\Http\\Client\\Factory',
        'Illuminate\\Http\\Client\\PendingRequest',
    ];

    private const string FACADE = 'Illuminate\\Support\\Facades\\Http';

    public function key(): string
    {
        return 'http-requests-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $requests = [];

        foreach ($finder->findInstanceOf($file->statements, Stmt\ClassLike::class) as $class) {
            $clientProperties = self::clientProperties($class);
            $clientMethods = self::clientMethods($class);
            $calls = [
                ...$finder->findInstanceOf($class->stmts, Expr\MethodCall::class),
                ...$finder->findInstanceOf($class->stmts, Expr\StaticCall::class),
            ];
            usort($calls, fn (Node $one, Node $other) => $one->getStartFilePos() <=> $other->getStartFilePos());

            foreach ($calls as $call) {
                if (self::isRequest($call, $clientProperties, $clientMethods)) {
                    $requests[] = [$class, $call];
                }
            }
        }

        $counts = [];

        foreach ($requests as [, $call]) {
            $method = DeclaredTypes::enclosing($call, Stmt\ClassMethod::class);
            $key = $method === null ? 0 : spl_object_id($method);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        $results = [];

        foreach ($requests as [$class, $call]) {
            $method = DeclaredTypes::enclosing($call, Stmt\ClassMethod::class);

            $results[] = [
                'line' => $call->getStartLine(),
                'class' => $class->name?->toString() ?? '',
                'method' => $method?->name->toString() ?? '',
                'isPrivate' => $method?->isPrivate() ?? false,
                'requestCount' => $counts[$method === null ? 0 : spl_object_id($method)],
                'variable' => self::variableHolding($call),
            ];
        }

        return $results;
    }

    /**
     * Whether the call sends a request: a send verb whose chain starts at the HTTP client with no send before it.
     *
     * @param  list<string>  $clientProperties
     * @param  list<string>  $clientMethods
     */
    private static function isRequest(
        Expr\MethodCall|Expr\StaticCall $call,
        array $clientProperties,
        array $clientMethods,
    ): bool
    {
        if (! self::isSend($call)) {
            return false;
        }

        if ($call instanceof Expr\StaticCall) {
            return self::isFacade($call);
        }

        $receiver = $call->var;

        while (! self::isClient($receiver, $clientProperties, $clientMethods)) {
            if ($receiver instanceof Expr\StaticCall) {
                return self::isFacade($receiver);
            }

            if (! $receiver instanceof Expr\MethodCall || self::isSend($receiver)) {
                return false;
            }

            $receiver = $receiver->var;
        }

        return true;
    }

    private static function isSend(Expr\MethodCall|Expr\StaticCall $call): bool
    {
        return $call->name instanceof Node\Identifier && in_array($call->name->toLowerString(), self::SEND_VERBS, true);
    }

    private static function isFacade(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Node\Name && $call->class->toString() === self::FACADE;
    }

    /**
     * Whether the expression is the HTTP client itself: $this->http of a client property, or $this->client() of a
     * method that returns one.
     *
     * @param  list<string>  $clientProperties
     * @param  list<string>  $clientMethods
     */
    private static function isClient(Node $receiver, array $clientProperties, array $clientMethods): bool
    {
        $isOnThis = ($receiver instanceof Expr\PropertyFetch || $receiver instanceof Expr\MethodCall)
            && $receiver->var instanceof Expr\Variable && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier;

        if (! $isOnThis) {
            return false;
        }

        $names = $receiver instanceof Expr\PropertyFetch ? $clientProperties : $clientMethods;

        return in_array($receiver->name->toString(), $names, true);
    }

    /**
     * The names of the class's properties typed as the HTTP client, promoted ones included.
     *
     * @return list<string>
     */
    private static function clientProperties(Stmt\ClassLike $class): array
    {
        $names = [];

        foreach ($class->getProperties() as $property) {
            if ($property->type !== null && self::isClientType($property->type)) {
                foreach ($property->props as $item) {
                    $names[] = $item->name->toString();
                }
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $isPromoted = $parameter->flags !== 0;

            if ($isPromoted && $parameter->type !== null && self::isClientType($parameter->type)
                && $parameter->var instanceof Expr\Variable && is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * The names of the class's methods that return the HTTP client.
     *
     * @return list<string>
     */
    private static function clientMethods(Stmt\ClassLike $class): array
    {
        $names = [];

        foreach ($class->getMethods() as $method) {
            if ($method->returnType !== null && self::isClientType($method->returnType)) {
                $names[] = $method->name->toString();
            }
        }

        return $names;
    }

    private static function isClientType(Node\Identifier|Node\Name|Node\ComplexType $type): bool
    {
        return array_intersect(DeclaredTypes::namesIn($type), self::CLIENT_TYPES) !== [];
    }

    /**
     * The variable the request's response is assigned to, through any throw calls after the request.
     */
    private static function variableHolding(Node $call): string|null
    {
        $held = $call;
        $parent = $held->getAttribute('parent');

        while ($parent instanceof Expr\MethodCall && $parent->var === $held && $parent->name instanceof Node\Identifier
            && in_array($parent->name->toLowerString(), self::THROW_VERBS, true)) {
            $held = $parent;
            $parent = $held->getAttribute('parent');
        }

        if (! $parent instanceof Expr\Assign || $parent->expr !== $held || ! $parent->var instanceof Expr\Variable) {
            return null;
        }

        return is_string($parent->var->name) ? $parent->var->name : null;
    }
}
