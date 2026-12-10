<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Routing\Router;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\Reflection\ClassConstant;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every call that hands a name and an array keyed by name on, as route() and its wrappers do, each written out or held
 * in a class constant, as "<name>|<keys, comma joined>|<path>:<line>"; RouteParametersTest keeps those whose name is
 * a route.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RouteNameCallsScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'route-name-calls-3';
    }

    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::find($file->statements, self::isNamedCall(...));
        $results = array_map(fn (Node $call) => self::resultOf($file, $call), $calls);

        return array_values(array_filter($results));
    }

    /**
     * Whether the node calls something with a name and an array as its first two arguments.
     */
    private static function isNamedCall(Node $node): bool
    {
        $isCall = $node instanceof FuncCall || $node instanceof MethodCall || $node instanceof StaticCall;

        return $isCall && ! $node->isFirstClassCallable() && count($node->getArgs()) >= 2
            && $node->getArgs()[1]->value instanceof Array_;
    }

    /**
     * The call as "<name>|<keys>|<path>:<line>" when its name and every key of its array are text, written out or
     * held in a class constant; none otherwise.
     */
    private static function resultOf(ParsedFile $file, Node $call): string|null
    {
        assert($call instanceof FuncCall || $call instanceof MethodCall || $call instanceof StaticCall);
        $name = self::textOf($call->getArgs()[0]->value, $call);
        $array = $call->getArgs()[1]->value;
        assert($array instanceof Array_);
        $keys = array_map(fn (Node\ArrayItem $item) => $item->key === null ? null : self::textOf($item->key, $call), $array->items);

        if ($name === null || in_array(null, $keys, true)) {
            return null;
        }

        return "{$name}|".implode(',', $keys)."|{$file->path}:{$call->getStartLine()}";
    }

    /**
     * The text an expression holds: a string written out, or the value of a class constant that holds one.
     */
    private static function textOf(Node $expression, Node $at): string|null
    {
        if ($expression instanceof String_) {
            return $expression->value;
        }

        if (! $expression instanceof ClassConstFetch || ! $expression->class instanceof Name || ! $expression->name instanceof Identifier) {
            return null;
        }

        $class = self::classNameOf($expression->class, $at);

        if (! ParsedFile::isLoadable($class)) {
            return null;
        }

        $value = ClassConstant::valueOf($class, $expression->name->toString());

        return is_string($value) ? $value : null;
    }

    /**
     * The full name of the class a constant is read from; self and static name the class the call sits in.
     */
    private static function classNameOf(Name $class, Node $at): string
    {
        if (! in_array($class->toLowerString(), ['self', 'static'], true)) {
            return $class->toString();
        }

        $node = $at;

        while ($node instanceof Node && ! $node instanceof ClassLike) {
            $node = $node->getAttribute('parent');
        }

        return $node instanceof ClassLike ? (string) $node->namespacedName : '';
    }

    // ----------[ Tests ]----------

    /**
     * Every call that builds a named route's address, route() or a wrapper handing it a name and its parameters, supplies
     * each parameter the route's path declares, so a renamed parameter fails here and not on the wire.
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
                return [new FixtureCase('a call naming a parameter by an old name is named', ['tests/Deprecated/Fixtures/RouteParameters/ConstantNamedCall.php', 'tests/Deprecated/Fixtures/RouteParameters/RenamedParameterCall.php', 'tests/Deprecated/Fixtures/RouteParameters'], ['accounts.account|accountId|tests/Deprecated/Fixtures/RouteParameters/ConstantNamedCall.php:17', 'reminders.list|tab|tests/Deprecated/Fixtures/RouteParameters/ConstantNamedCall.php:22', 'accounts.account|accountId|tests/Deprecated/Fixtures/RouteParameters/RenamedParameterCall.php:14'])];
            }

            /**
             * The query values that choose what a page shows, which each have a route path of their own instead.
             */
            private const array SELECTED_VIEW_KEYS = ['project', 'tab', 'section', 'view', 'shown', 'panel'];

            public function test_every_named_route_call_supplies_each_parameter_its_path_declares(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders), 'Name each parameter as the route path declares it.');
            }

            public function test_a_call_naming_a_parameter_by_an_old_name_is_named(): void
            {
                $this->assertSame(
                    [
                        'tests/Deprecated/Fixtures/RouteParameters/ConstantNamedCall.php:17',
                        'tests/Deprecated/Fixtures/RouteParameters/ConstantNamedCall.php:22',
                        'tests/Deprecated/Fixtures/RouteParameters/RenamedParameterCall.php:14',
                    ],
                    self::locationsOf($this->faultsIn([base_path('tests/Deprecated/Fixtures/RouteParameters')])),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $calls = array_merge([], ...array_values(ArchitectureTester::findingsInFolders(RouteNameCallsScan::class, $folders)));
                $routes = $this->app->make(Router::class)->getRoutes();
                $faults = [];

                foreach ($calls as $call) {
                    [$name, $keys, $location] = explode('|', $call, 3);
                    $route = $routes->getByName($name);

                    if ($route === null) {
                        continue;
                    }

                    $optional = array_filter(
                        $route->parameterNames(),
                        fn (string $parameter) => str_contains($route->uri(), "{{$parameter}?}"),
                    );
                    $missing = array_diff($route->parameterNames(), $optional, array_filter(explode(',', $keys)));

                    if ($missing !== []) {
                        $faults[] = str_replace(base_path().'/', '', $location)." builds {$name} without ".implode(', ', $missing);
                    }

                    $queryKeys = array_diff(explode(',', $keys), $route->parameterNames());
                    $selectedViews = array_intersect($queryKeys, self::SELECTED_VIEW_KEYS);

                    if ($selectedViews !== []) {
                        $faults[] = str_replace(base_path().'/', '', $location)." passes {$name} the chosen ".implode(', ', $selectedViews).' as a query value';
                    }
                }

                return $faults;
            }
        };
    }
}
