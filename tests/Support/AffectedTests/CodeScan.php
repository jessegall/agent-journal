<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Composer\InstalledVersions;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PhpParser\NodeFinder;
use ReflectionClass;
use Tests\Support\ScanCache\CodeDependentScan;
use Tests\Support\ScanCache\Exceptions\ParseFailed;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;
use Tests\Support\ScanCache\ScriptImports;

/**
 * Reads one PHP file's syntax tree into the facts the affected-test selection follows. They are kept by the file's path
 * and content and the version of this scan, so every checkout reads only what no other one has read.
 *
 * @implements FileScan<FileSummary>
 */
final readonly class CodeScan implements CodeDependentScan, FileScan
{
    /**
     * The packages whose version decides what a file's facts are.
     */
    private const array PACKAGES = ['nikic/php-parser', 'laravel/framework', 'doctrine/inflector'];

    /**
     * The attribute that marks a PHPUnit test method.
     */
    private const string TEST_ATTRIBUTE = 'PHPUnit\Framework\Attributes\Test';

    /**
     * The attribute that puts a PHPUnit test class in a group.
     */
    private const string GROUP_ATTRIBUTE = 'PHPUnit\Framework\Attributes\Group';

    /**
     * The methods whose parameter types name what a handler or listener serves.
     */
    private const array HANDLING_METHODS = ['handle', '__invoke'];

    /**
     * The start of a test in a script; one that runs with several sets of data counts once.
     */
    private const string SCRIPT_TEST = '/^\h*(?:it|test)(?:\.\w+)*(?:<[^>\n]*>)?\(/m';

    /**
     * The calls that name a route.
     */
    private const array ROUTE_CALLS = ['route', 'to_route', 'redirectToRoute', 'routeIs', 'assertRedirectToRoute'];

    /**
     * The Schema calls whose first argument is a table a migration creates or changes.
     */
    private const array SCHEMA_CALLS = ['create', 'table', 'drop', 'dropIfExists', 'rename'];

    /**
     * Finds nodes of a type in a syntax tree.
     */
    private NodeFinder $finder;

    /**
     * @param  string  $packages  the versions of the packages the facts rest on
     */
    public function __construct(private string $packages)
    {
        $this->finder = new NodeFinder();
    }

    /**
     * The scan with the packages this checkout has installed.
     */
    public static function installed(): self
    {
        return new self(implode(',', array_map(InstalledVersions::getReference(...), self::PACKAGES)));
    }

    #[Override]
    public function key(): string
    {
        return "affected-tests:{$this->packages}";
    }

    #[Override]
    public function codeFiles(): array
    {
        $classes = [FileSummary::class, FrontendModules::class, ParsedTreeCache::class, ScriptImports::class];

        return array_map(static fn (string $class): string => (string) new ReflectionClass($class)->getFileName(), $classes);
    }

    /**
     * The one summary of the file; an empty one for a file that does not parse. Its tree is not kept: with the summary
     * nothing reads it again, and the trees of the whole code would push those of the rules out of the store.
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (FrontendModules::isScript($file->path)) {
            return [$this->scriptSummaryOf($file)];
        }

        try {
            return [$this->summaryOf(ParsedTreeCache::scratch($file->path, $file->code))];
        } catch (ParseFailed) {
            return [new FileSummary()];
        }
    }

    /**
     * What a file of the frontend imports and, for a file of tests, each test it holds.
     */
    private function scriptSummaryOf(ParsedFile $file): FileSummary
    {
        $count = FrontendModules::isTest($file->path) ? (int) preg_match_all(self::SCRIPT_TEST, $file->code) : 0;

        return new FileSummary(
            testMethods: array_map(static fn (int $number): string => "test {$number}", $count === 0 ? [] : range(1, $count)),
            imports: ScriptImports::in($file->code),
        );
    }

    /**
     * What the syntax tree of a file says about it.
     *
     * @param  list<Node>  $statements
     * @return FileSummary
     */
    private function summaryOf(array $statements): FileSummary
    {
        $declares = [];
        $serves = [];
        $testMethods = [];
        $tables = [];
        $routes = [];
        $groups = [];
        $extends = '';

        foreach ($this->finder->findInstanceOf($statements, ClassLike::class) as $class) {
            if ($class->namespacedName !== null) {
                $declares[] = $class->namespacedName->toString();
            }

            if ($class instanceof Class_) {
                $extends = $extends === '' ? ($class->extends?->toString() ?? '') : $extends;

                array_push($groups, ...$this->groupsOf($class));

                foreach ($class->implements as $interface) {
                    $serves[] = $interface->toString();
                }

                array_push($tables, ...$this->modelTablesOf($class));
                array_push($routes, ...$this->attributeArgumentsOf($class, 'Route', 1));
            }

            foreach ($class->getMethods() as $method) {
                if ($this->isTest($method)) {
                    $testMethods[] = $method->name->toString();
                }

                array_push($serves, ...$this->handledTypesOf($method));
            }
        }

        $names = array_values(array_unique(array_map(
            fn (Name\FullyQualified $name): string => $name->toString(),
            $this->finder->findInstanceOf($statements, Name\FullyQualified::class),
        )));

        return new FileSummary(
            declares: $declares,
            names: $names,
            serves: array_values(array_unique($serves)),
            links: $this->linksOf($statements),
            testMethods: $testMethods,
            definesRoutes: [...$this->stringArgumentsOf($statements, MethodCall::class, ['name'], 0), ...$routes],
            usesRoutes: $this->stringArgumentsOf($statements, CallLike::class, self::ROUTE_CALLS, 0),
            tables: array_values(array_unique([...$tables, ...$this->schemaTablesOf($statements)])),
            groups: $groups,
            extends: $extends,
            configKeys: $this->configKeysOf($statements),
        );
    }

    /**
     * The classes one call names together as X::class, directly or in an array argument.
     *
     * @param  array<Node>  $statements
     * @return list<list<string>>
     */
    private function linksOf(array $statements): array
    {
        $links = [];

        foreach ($this->finder->findInstanceOf($statements, CallLike::class) as $call) {
            if ($call->isPartialFunctionApplication()) {
                continue;
            }

            $classes = [];

            foreach ($call->getArgs() as $argument) {
                $values = $argument->value instanceof Array_
                    ? array_map(fn (Node\ArrayItem $item): Node\Expr => $item->value, $argument->value->items)
                    : [$argument->value];

                foreach ($values as $value) {
                    if ($value instanceof ClassConstFetch && $value->class instanceof Name
                        && $value->name instanceof Identifier && $value->name->toString() === 'class') {
                        $classes[] = $value->class->toString();
                    }
                }
            }

            $classes = array_values(array_unique($classes));

            if (count($classes) > 1) {
                $links[] = $classes;
            }
        }

        return $links;
    }

    /**
     * The string literal at one argument position of the named calls of one type.
     *
     * @param  array<Node>  $statements
     * @param  class-string<Node>  $type
     * @param  list<string>  $callNames
     * @param  int  $position
     * @return list<string>
     */
    private function stringArgumentsOf(array $statements, string $type, array $callNames, int $position): array
    {
        $values = [];

        foreach ($this->finder->findInstanceOf($statements, $type) as $call) {
            if (! $call instanceof CallLike || $call->isPartialFunctionApplication() || ! in_array(
                $this->callName($call),
                $callNames,
                true,
            )) {
                continue;
            }

            $argument = $call->getArgs()[$position] ?? null;

            if ($argument instanceof Arg && $argument->value instanceof String_) {
                $values[] = $argument->value->value;
            }
        }

        return array_values(array_unique($values));
    }

    /**
     * The function or method name a call makes, or an empty string for a dynamic one.
     */
    private function callName(CallLike $call): string
    {
        $name = match (true) {
            $call instanceof FuncCall => $call->name,
            $call instanceof MethodCall, $call instanceof StaticCall => $call->name,
            default => null,
        };

        if ($name instanceof Name) {
            return $name->getLast();
        }

        if ($name instanceof Identifier) {
            return $name->toString();
        }

        return '';
    }

    /**
     * The config keys the file reads: through config('key'), a Config facade read or the #[Config('key')] attribute.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private function configKeysOf(array $statements): array
    {
        $keys = $this->stringArgumentsOf($statements, FuncCall::class, ['config'], 0);

        foreach ($this->finder->findInstanceOf($statements, StaticCall::class) as $call) {
            if ($call->class instanceof Name && $call->class->getLast() === 'Config' && ! $call->isPartialFunctionApplication()) {
                $argument = $call->getArgs()[0] ?? null;

                if ($argument instanceof Arg && $argument->value instanceof String_) {
                    $keys[] = $argument->value->value;
                }
            }
        }

        foreach ($this->finder->findInstanceOf($statements, Node\Attribute::class) as $attribute) {
            $argument = $attribute->args[0] ?? null;

            if ($attribute->name->getLast() === 'Config' && $argument !== null && $argument->value instanceof String_) {
                $keys[] = $argument->value->value;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * The tables the Schema calls of a migration create, change, drop or rename.
     *
     * @param  array<Node>  $statements
     * @return list<string>
     */
    private function schemaTablesOf(array $statements): array
    {
        $tables = [];

        foreach ($this->finder->findInstanceOf($statements, StaticCall::class) as $call) {
            if (! $call->class instanceof Name || $call->class->getLast() !== 'Schema'
                || ! in_array($this->callName($call), self::SCHEMA_CALLS, true)) {
                continue;
            }

            $argument = $call->getArgs()[0] ?? null;

            if ($argument instanceof Arg && $argument->value instanceof String_) {
                $tables[] = $argument->value->value;
            }
        }

        return $tables;
    }

    /**
     * The table an Eloquent model maps: its $table property, or the plural snake case of its name.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private function modelTablesOf(Class_ $class): array
    {
        $extends = $class->extends?->toString() ?? '';

        if ($class->name === null || ! preg_match('~(Model|Authenticatable|Pivot)$~', $extends)) {
            return [];
        }

        foreach ($this->attributeArgumentsOf($class, 'Table', 0) as $table) {
            return [$table];
        }

        foreach ($this->finder->findInstanceOf($class->stmts, Property::class) as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === 'table' && $item->default instanceof String_) {
                    return [$item->default->value];
                }
            }
        }

        return [Str::snake(Str::pluralStudly($class->name->toString()))];
    }

    /**
     * The text each attribute of the name on the class gives at the position, such as the table of Table or the route
     * name of Route.
     *
     * @param  Class_  $class
     * @param  string  $attribute
     * @param  int  $position
     * @return list<string>
     */
    private function attributeArgumentsOf(Class_ $class, string $attribute, int $position): array
    {
        $values = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $found) {
                $argument = $found->args[$position]->value ?? null;
                $isNamed = $found->name->getLast() === $attribute;

                if ($isNamed && $argument instanceof String_) {
                    $values[] = $argument->value;
                }
            }
        }

        return $values;
    }

    /**
     * The PHPUnit groups a class carries through its Group attributes.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private function groupsOf(Class_ $class): array
    {
        $groups = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0] ?? null;

                if ($attribute->name->toString() === self::GROUP_ATTRIBUTE && $argument !== null && $argument->value instanceof String_) {
                    $groups[] = $argument->value->value;
                }
            }
        }

        return $groups;
    }

    /**
     * The classes a handle or __invoke method takes, which its class serves.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private function handledTypesOf(ClassMethod $method): array
    {
        if (! in_array($method->name->toString(), self::HANDLING_METHODS, true)) {
            return [];
        }

        $types = [];

        foreach ($method->params as $parameter) {
            if ($parameter->type instanceof Name) {
                $types[] = $parameter->type->toString();
            }
        }

        return $types;
    }

    /**
     * Whether a method is a PHPUnit test: public, and named test… or marked with the Test attribute.
     */
    private function isTest(ClassMethod $method): bool
    {
        if (! $method->isPublic()) {
            return false;
        }

        if (str_starts_with($method->name->toString(), 'test')) {
            return true;
        }

        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === self::TEST_ATTRIBUTE) {
                    return true;
                }
            }
        }

        return false;
    }
}
