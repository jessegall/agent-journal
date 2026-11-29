<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Declarations\Page;
use App\Navigation\Declarations\DomainClient;
use App\Web\Creation\SurfaceDefinition;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\ResponseFactory;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Every way a file registers or renders a page outside a declared layout: a Page::build() chain that names a component
 * or never calls declaredLayout() (detail: its key), a new Page, a new SurfaceDefinition (guest-surface when it is the
 * guest layout's), and each Inertia render entry point.
 *
 * @implements FileScan<array{line: int, type: string, detail: string}>
 */
final readonly class PageDeclarationScan implements FileScan
{
    public function key(): string
    {
        return 'page-declarations-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Expr\StaticCall::class) as $call) {
            if (self::isStaticCall($call, Page::class, 'build')) {
                array_push($results, ...self::pageChain($call));
            }

            if (self::isStaticCall($call, Inertia::class, 'render') || self::isStaticCall($call, Route::class, 'inertia')) {
                $results[] = ['line' => $call->getStartLine(), 'type' => 'render', 'detail' => ''];
            }
        }

        foreach ($finder->findInstanceOf($file->statements, Expr\New_::class) as $new) {
            $class = $new->class instanceof Node\Name ? $new->class->toString() : null;

            if ($class === Page::class) {
                $results[] = ['line' => $new->getStartLine(), 'type' => 'new-page', 'detail' => ''];
            }

            if ($class === SurfaceDefinition::class) {
                $results[] = ['line' => $new->getStartLine(), 'type' => self::surfaceType($new), 'detail' => ''];
            }
        }

        foreach ($finder->findInstanceOf($file->statements, Expr\FuncCall::class) as $call) {
            if ($call->name instanceof Node\Name && $call->name->toLowerString() === 'inertia' && $call->args !== []) {
                $results[] = ['line' => $call->getStartLine(), 'type' => 'render', 'detail' => ''];
            }
        }

        foreach ($finder->findInstanceOf($file->statements, Expr\MethodCall::class) as $call) {
            if (self::nameOf($call) === 'render' && self::isResponseFactory($call->var)) {
                $results[] = ['line' => $call->getStartLine(), 'type' => 'render', 'detail' => ''];
            }
        }

        usort($results, fn (array $one, array $other) => $one['line'] <=> $other['line']);

        return $results;
    }

    /**
     * The chain on a Page::build(), found at its component() when it names one, else at build() when it never calls
     * declaredLayout().
     *
     * @return list<array{line: int, type: string, detail: string}>
     */
    private static function pageChain(Expr\StaticCall $build): array
    {
        $links = [];
        $link = $build;

        while (($parent = $link->getAttribute('parent')) instanceof Expr\MethodCall && $parent->var === $link) {
            $links[] = $parent;
            $link = $parent;
        }

        $key = '';
        $component = null;
        $isDeclared = false;

        foreach ($links as $call) {
            $argument = $call->getArgs()[0]->value ?? null;
            $method = self::nameOf($call);
            $key = $method === 'key' && $argument instanceof String_ ? $argument->value : $key;
            $component = $method === 'component' ? $component ?? $call->name : $component;
            $isDeclared = $isDeclared || $method === 'declaredLayout';
        }

        if ($component instanceof Node) {
            return [['line' => $component->getStartLine(), 'type' => 'page', 'detail' => $key]];
        }

        return $isDeclared ? [] : [['line' => $build->name->getStartLine(), 'type' => 'page', 'detail' => $key]];
    }

    private static function surfaceType(Expr\New_ $new): string
    {
        $layout = $new->getArgs()[2]->value ?? null;
        $isGuest = $layout instanceof Expr\ClassConstFetch
            && $layout->class instanceof Node\Name
            && $layout->class->toString() === DomainClient::class
            && $layout->name instanceof Node\Identifier
            && $layout->name->toString() === 'GUEST_LAYOUT';

        return $isGuest ? 'guest-surface' : 'surface';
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
     * @param  array<Node\Param>  $params
     */
    private static function typesFactory(array $params, string $name): bool
    {
        foreach ($params as $param) {
            $isNamed = $param->var instanceof Expr\Variable && $param->var->name === $name;

            if ($isNamed && $param->type instanceof Node\Name && $param->type->toString() === ResponseFactory::class) {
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
        $promoted = $constructor === null ? [] : array_filter($constructor->params, fn (Node\Param $param) => $param->flags !== 0);

        return self::typesFactory($promoted, $name);
    }
}
