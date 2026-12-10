<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\ResponseFactory;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Each Inertia render entry point a file holds: Inertia::render, Route::inertia, inertia() and a ResponseFactory's
 * render.
 *
 * @extends ArchitectureValidator<array{line: int, type: string, detail: string}>
 */
final readonly class PageDeclarationScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'page-renders-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\StaticCall::class) as $call) {
            if (self::isStaticCall($call, Inertia::class, 'render') || self::isStaticCall($call, Route::class, 'inertia')) {
                $results[] = ['line' => $call->getStartLine(), 'type' => 'render', 'detail' => ''];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\FuncCall::class) as $call) {
            if ($call->name instanceof Node\Name && $call->name->toLowerString() === 'inertia' && $call->args !== []) {
                $results[] = ['line' => $call->getStartLine(), 'type' => 'render', 'detail' => ''];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class) as $call) {
            if (self::nameOf($call) === 'render' && self::isResponseFactory($call->var)) {
                $results[] = ['line' => $call->getStartLine(), 'type' => 'render', 'detail' => ''];
            }
        }

        usort($results, fn (array $one, array $other) => $one['line'] <=> $other['line']);

        return $results;
    }

    private static function isStaticCall(Expr\StaticCall $call, string $class, string $method): bool
    {
        return $call->class instanceof Node\Name
            && $call->class->toString() === $class
            && $call->name instanceof Node\Identifier
            && $call->name->toString() === $method;
    }

    private static function nameOf(Expr\MethodCall $call): string
    {
        return $call->name instanceof Node\Identifier ? $call->name->toString() : '';
    }

    /**
     * Whether the receiver is $this->property or a variable that the enclosing function or class types ResponseFactory.
     */
    private static function isResponseFactory(Expr $receiver): bool
    {
        $isProperty = $receiver instanceof Expr\PropertyFetch
            && $receiver->var instanceof Expr\Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Node\Identifier;
        $name = match (true) {
            $isProperty => $receiver->name->toString(),
            $receiver instanceof Expr\Variable && is_string($receiver->name) => $receiver->name,
            default => null,
        };
        $scope = $receiver->getAttribute('parent');

        while ($name !== null && $scope instanceof Node) {
            if (! $isProperty && $scope instanceof Node\FunctionLike && self::typesFactory($scope->getParams(), $name)) {
                return true;
            }

            if ($scope instanceof Node\Stmt\ClassLike) {
                return $isProperty && self::hasFactoryProperty($scope, $name);
            }

            $scope = $scope->getAttribute('parent');
        }

        return false;
    }

    /**
     * @param  array<Node\Param>  $parameters
     */
    private static function typesFactory(array $parameters, string $name): bool
    {
        foreach ($parameters as $parameter) {
            $isNamed = $parameter->var instanceof Expr\Variable && $parameter->var->name === $name;

            if ($isNamed && $parameter->type instanceof Node\Name && $parameter->type->toString() === ResponseFactory::class) {
                return true;
            }
        }

        return false;
    }

    private static function hasFactoryProperty(Node\Stmt\ClassLike $class, string $name): bool
    {
        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $declared) {
                $isFactory = $property->type instanceof Node\Name && $property->type->toString() === ResponseFactory::class;

                if ($declared->name->toString() === $name && $isFactory) {
                    return true;
                }
            }
        }

        $constructor = $class->getMethod('__construct');
        $promoted = $constructor === null ? [] : array_filter($constructor->params, fn (Node\Param $parameter) => $parameter->flags !== 0);

        return self::typesFactory($promoted, $name);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a render is caught', ['tests/Fixtures/DeclaredPages'], [['line' => 16, 'type' => 'render', 'detail' => '']])];
    }
}
