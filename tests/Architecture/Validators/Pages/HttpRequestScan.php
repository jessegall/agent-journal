<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every HTTP request a file sends, on a chain from the HTTP client, a Factory or PendingRequest member or the Http
 * facade: the method it sits in, whether that method is private, how many requests it sends, and the variable its
 * response is assigned to.
 *
 * @extends CodeValidator<array{
 *     line: int,
 *     class: string,
 *     method: string,
 *     isPrivate: bool,
 *     requestCount: int,
 *     variable: string|null,
 * }>
 */
final readonly class HttpRequestScan extends CodeValidator
{
    /**
     * The send verbs.
     */
    private const array SEND_VERBS = [
        'get',
        'post',
        'put',
        'patch',
        'delete',
        'head',
        'send',
    ];

    /**
     * The throw verbs.
     */
    private const array THROW_VERBS = [
        'throw',
        'throwif',
        'throwunless',
    ];

    /**
     * The client types.
     */
    private const array CLIENT_TYPES = [
        'Illuminate\\Http\\Client\\Factory',
        'Illuminate\\Http\\Client\\PendingRequest',
    ];

    /**
     * The facade.
     */
    private const string FACADE = 'Illuminate\\Support\\Facades\\Http';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'http-requests-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $requests = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $class) {
            $clientProperties = self::clientProperties($class);
            $clientMethods = self::clientMethods($class);

            $calls = [
                ...NodeIndex::findInstanceOf($class->stmts, Expr\MethodCall::class),
                ...NodeIndex::findInstanceOf($class->stmts, Expr\StaticCall::class),
            ];

            usort($calls, fn (Node $one, Node $other) => $one->getStartFilePos() <=> $other->getStartFilePos());

            foreach ($calls as $call) {
                if (self::isRequest($call, $clientProperties, $clientMethods)) {
                    $requests[] = [
                        $class,
                        $call,
                    ];
                }
            }
        }

        $counts = [];

        foreach ($requests as [, $call]) {
            $method = DeclaredTypeReader::enclosing($call, Stmt\ClassMethod::class);
            $key = $method === null ? 0 : spl_object_id($method);

            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        $results = [];

        foreach ($requests as [$class, $call]) {
            $method = DeclaredTypeReader::enclosing($call, Stmt\ClassMethod::class);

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
     * Whether the call sends a request: a send method whose chain starts at the HTTP client with no send before it.
     *
     * @param  Expr\MethodCall|Expr\StaticCall  $call
     * @param  list<string>  $clientProperties
     * @param  list<string>  $clientMethods
     * @return bool
     */
    private static function isRequest(
        Expr\MethodCall|Expr\StaticCall $call,
        array $clientProperties,
        array $clientMethods,
    ): bool {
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

    /**
     * @param  Expr\MethodCall|Expr\StaticCall  $call
     * @return bool
     */
    private static function isSend(Expr\MethodCall|Expr\StaticCall $call): bool
    {
        return $call->name instanceof Node\Identifier && in_array($call->name->toLowerString(), self::SEND_VERBS, true);
    }

    /**
     * @param  Expr\StaticCall  $call
     * @return bool
     */
    private static function isFacade(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Node\Name && $call->class->toString() === self::FACADE;
    }

    /**
     * Whether the expression is the HTTP client itself: $this->http of a client property, or $this->client() of a
     * method that returns one.
     *
     * @param  Node  $receiver
     * @param  list<string>  $clientProperties
     * @param  list<string>  $clientMethods
     * @return bool
     */
    private static function isClient(Node $receiver, array $clientProperties, array $clientMethods): bool
    {
        $isOnSelf = ($receiver instanceof Expr\PropertyFetch || $receiver instanceof Expr\MethodCall)
            && $receiver->var instanceof Expr\Variable && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier;

        if (! $isOnSelf) {
            return false;
        }

        $names = $receiver instanceof Expr\PropertyFetch ? $clientProperties : $clientMethods;

        return in_array($receiver->name->toString(), $names, true);
    }

    /**
     * The names of the class's properties typed as the HTTP client, promoted ones included.
     *
     * @param  Stmt\ClassLike  $class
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
     * @param  Stmt\ClassLike  $class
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

    /**
     * @param  Node\Identifier|Node\Name|Node\ComplexType  $type
     * @return bool
     */
    private static function isClientType(Node\Identifier|Node\Name|Node\ComplexType $type): bool
    {
        return array_intersect(DeclaredTypeReader::namesIn($type), self::CLIENT_TYPES) !== [];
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

        if (is_string($parent->var->name)) {
            return $parent->var->name;
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * An outgoing HTTP request is built and sent in a method of its own, named for the call: a private method that sends
     * only that request, or a method of a client class (such as the DockerClient) that holds one endpoint each. What the
     * HTTP client returned is a response, so a variable holding it is named $response, never $answer.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('an inline request and a response named otherwise are caught', ['tests/Fixtures/Architecture/HttpRequests/SendsRequest.php'], [
                        [
                            'line' => 22,
                            'class' => 'SendsRequest',
                            'method' => 'inlineRequest',
                            'isPrivate' => false,
                            'requestCount' => 1,
                            'variable' => null,
                        ],
                        [
                            'line' => 27,
                            'class' => 'SendsRequest',
                            'method' => 'heldAsReply',
                            'isPrivate' => false,
                            'requestCount' => 1,
                            'variable' => 'reply',
                        ],
                        [
                            'line' => 41,
                            'class' => 'SendsRequest',
                            'method' => 'fetchStatus',
                            'isPrivate' => true,
                            'requestCount' => 1,
                            'variable' => 'response',
                        ],
                        [
                            'line' => 48,
                            'class' => 'SendsRequest',
                            'method' => 'pingTwice',
                            'isPrivate' => true,
                            'requestCount' => 2,
                            'variable' => null,
                        ],
                        [
                            'line' => 49,
                            'class' => 'SendsRequest',
                            'method' => 'pingTwice',
                            'isPrivate' => true,
                            'requestCount' => 2,
                            'variable' => null,
                        ],
                    ]),
                ];
            }

            /**
             * The how to move.
             */
            private const string HOW_TO_MOVE = 'Build and send each of these HTTP requests in a private method of its own, '
                ."named for the call, and let the public method call it:\n";

            /**
             * The how to name.
             */
            private const string HOW_TO_NAME = 'Name each of these variables $response, '
                ."since it holds what the HTTP client returned:\n";

            /**
             * The client suffix.
             */
            private const string CLIENT_SUFFIX = 'Client';

            public function test_every_http_request_sits_in_a_method_alone(): void
            {
                $misplaced = [];

                foreach (self::requestsByFile() as $path => $requests) {
                    foreach (array_filter($requests, self::isMisplaced(...)) as $request) {
                        $misplaced[] = "{$path}:{$request['line']} {$request['class']}::{$request['method']}";
                    }
                }

                $this->assertNoResults($misplaced, self::HOW_TO_MOVE.implode("\n", $misplaced));
            }

            public function test_what_the_http_client_returned_is_named_response(): void
            {
                $misnamed = [];

                foreach (self::requestsByFile() as $path => $requests) {
                    foreach (array_filter($requests, self::isMisnamed(...)) as $request) {
                        $misnamed[] = "{$path}:{$request['line']} \${$request['variable']}";
                    }
                }

                $this->assertNoResults($misnamed, self::HOW_TO_NAME.implode("\n", $misnamed));
            }

            public function test_an_inline_request_and_a_response_named_otherwise_are_caught(): void
            {
                $fixture = base_path('tests/Fixtures/Architecture/HttpRequests/SendsRequest.php');
                $requests = CodeValidatorRegistry::findings(HttpRequestScan::class, [$fixture]);

                $misplaced = array_column(array_filter($requests, self::isMisplaced(...)), 'method');
                $misnamed = array_column(array_filter($requests, self::isMisnamed(...)), 'variable');

                $this->assertSame(['inlineRequest', 'heldAsReply', 'pingTwice', 'pingTwice'], $misplaced);
                $this->assertSame(['reply'], $misnamed);
                $this->assertCount(5, $requests);
            }

            /**
             * @return array<string, list<array{
             *     line: int,
             *     class: string,
             *     method: string,
             *     isPrivate: bool,
             *     requestCount: int,
             *     variable: string|null,
             * }>>
             */
            private static function requestsByFile(): array
            {
                $requestsByFile = [];

                $folders = [
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ];

                foreach (CodeValidatorRegistry::findingsInFolders(HttpRequestScan::class, $folders) as $path => $requests) {
                    $requestsByFile[substr($path, strlen(base_path()) + 1)] = $requests;
                }

                return $requestsByFile;
            }

            /**
             * A request shares its method with another, or sits in a method other code can call outside a client class.
             *
             * @param  array{class: string, isPrivate: bool, requestCount: int}  $request
             * @return bool
             */
            private static function isMisplaced(array $request): bool
            {
                $isClient = str_ends_with($request['class'], self::CLIENT_SUFFIX);

                return $request['requestCount'] > 1 || (! $request['isPrivate'] && ! $isClient);
            }

            /**
             * @param  array{variable: string|null}  $request
             * @return bool
             */
            private static function isMisnamed(array $request): bool
            {
                return $request['variable'] !== null && $request['variable'] !== 'response';
            }
        };
    }
}
