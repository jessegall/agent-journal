<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use App\Engine\Reflection\Reflector;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\ResponseFactory;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Each Inertia render entry point a file holds: Inertia::render, Route::inertia, inertia() and a ResponseFactory's
 * render.
 *
 * @extends ArchitectureValidator<array{line: int, type: string, detail: string}>
 */
final readonly class PageDeclarationScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Every page is rendered by the controller of a page route; nothing else renders one.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a render is caught', ['tests/Deprecated/Fixtures/DeclaredPages'], [['line' => 16, 'type' => 'render', 'detail' => '']])];
            }

            /**
             * How a page past the declarations is put right, shown with every finding.
             */
            private const string HOW_TO_FIX = 'Render the page from the controller of a page route in its owner\'s route file.';

            /**
             * The renders allowed beside the page routes' controllers: the page controller every page route calls, the setup
             * page's own controller and the page that answers an unknown address.
             */
            private const array ALLOWED = [
                'app/Http/Controllers/RenderPageController.php render',
                'app/Http/Controllers/Setup/SetupPageController.php render',
                'app/Http/Responses/NotFoundResponder.php render',
            ];

            public function test_a_render_is_caught(): void
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(PageDeclarationScan::class, [dirname(__DIR__, 2).'/Deprecated/Fixtures/DeclaredPages']) as $path => $findings) {
                    foreach ($findings as $finding) {
                        $found[] = [basename($path).":{$finding['line']}", $finding['type']];
                    }
                }

                sort($found);

                $this->assertSame([['FoundPage.php:16', 'render']], $found);
            }

            public function test_every_render_is_a_page_routes_controller(): void
            {
                $past = $this->pagesPastTheDeclarations();

                $this->assertSame([], $past, self::HOW_TO_FIX."\n".implode("\n", $past));
            }

            /**
             * Every finding outside its allowed place, as "path key", sorted with duplicates kept.
             *
             * @return list<string>
             */
            private function pagesPastTheDeclarations(): array
            {
                $entries = [];
                $folders = [app_path(), ...DomainFileReader::domainCode()];
                $allowed = [...self::ALLOWED, ...$this->pageRouteRenders()];

                foreach (ArchitectureTester::findingsInFolders(PageDeclarationScan::class, $folders) as $path => $findings) {
                    $relative = substr($path, strlen(base_path()) + 1);

                    foreach ($findings as $finding) {
                        $entry = "{$relative} {$finding['type']}";

                        if (! in_array($entry, $allowed, true)) {
                            $entries[] = $entry;
                        }
                    }
                }

                sort($entries);

                return $entries;
            }

            /**
             * The render of each page route's controller, as "path render": a controller renders its own page object.
             *
             * @return list<string>
             */
            private function pageRouteRenders(): array
            {
                $renders = [];

                foreach ($this->app->make(Router::class)->getRoutes()->getRoutes() as $route) {
                    $controller = $route->getControllerClass();

                    $isPage = array_key_exists(DeclaredPageCatalogue::PAGE_MARK, $route->defaults);

                    if ($isPage && $controller !== null && Reflector::isExistingClass($controller)) {
                        $file = Reflector::of($controller)->fileName()->get();
                        $renders[] = substr($file, strlen(base_path()) + 1).' render';
                    }
                }

                return $renders;
            }
        };
    }
}
