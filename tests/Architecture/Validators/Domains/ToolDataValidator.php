<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Reflection\DeclaredType;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ToolDataWriter;

/**
 * An MCP tool that builds a value class from its request by hand, or passes the request's values to another method that
 * gives one. Every tool builds it with XData::from($request), or in the class's fromTool(). Each fault is
 * "place<TAB>method() builds class", with "through <method>()" for a call of another method.
 *
 * @extends CodeValidator<string>
 */
final readonly class ToolDataValidator extends CodeValidator
{
    /**
     * The request.
     */
    private const string REQUEST = 'Laravel\Mcp\Request';

    /**
     * How the name of every MCP tool ends.
     */
    private const string TOOL = 'Tool';

    /**
     * The value endings.
     */
    private const array VALUE_ENDINGS = [
        'Data',
        'Dto',
    ];

    /**
     * The names a class uses for itself in a static call.
     */
    private const array SELF_CLASS_NAMES = [
        'self',
        'static',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tool-data:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (self::handBuiltIn($class) as [$method, $build]) {
                $built = $build->class instanceof Name ? $build->class->getLast() : '';

                $faults[] = "{$file->path}:{$build->getStartLine()}\t{$method->name}() builds {$built}";
            }

            foreach (self::callBuildsIn($class, $file) as [$method, $call, $built]) {
                $calledName = $call->name instanceof Identifier ? $call->name->toString() : '';
                $location = "{$file->path}:{$call->getStartLine()}";

                $faults[] = "{$location}\t{$method->name}() builds {$built} through {$calledName}()";
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_merge([], ...array_values($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Build it with XData::from($request), and give the class a fromTool() when its values are not the arguments '
            .'as they came: php tools/refactor tool-data --apply. A helper that makes the Data of the '
            .'request\'s values goes: the command takes those values, and its handler or model works out the rest.';
    }

    /**
     * The value classes a tool builds from its request by hand, each with the method that does.
     *
     * @param  Class_  $class
     * @return list<array{ClassMethod, StaticCall|New_}>
     */
    public static function handBuiltIn(Class_ $class): array
    {
        $isTool = str_ends_with($class->name?->toString() ?? '', self::TOOL);
        $builds = [];

        foreach ($isTool ? $class->getMethods() : [] as $method) {
            $request = self::requestNameOf($method);

            foreach ($request === null ? [] : self::buildsIn($method) as $build) {
                if (! self::isFromRequest($build, $request) && ! self::isFromRecord($build, $method, $request)) {
                    $builds[] = [
                        $method,
                        $build,
                    ];
                }
            }
        }

        return $builds;
    }

    /**
     * The calls in a tool that hand values of its request to a support method whose result is a value class, each with the
     * method it stands in and the short name of the class the support method gives.
     *
     * @param  Class_  $class
     * @param  ParsedFile  $file
     * @return list<array{ClassMethod, MethodCall|StaticCall, string}>
     */
    private static function callBuildsIn(Class_ $class, ParsedFile $file): array
    {
        $isTool = str_ends_with($class->name?->toString() ?? '', self::TOOL);
        $builds = [];

        foreach ($isTool ? $class->getMethods() : [] as $method) {
            $request = self::requestNameOf($method);
            $requestValues = $request === null ? [] : self::requestValuesIn($method, $request);

            foreach (self::methodCallsIn($method) as $call) {
                $arguments = $call->getArgs();
                $isFed = array_any($arguments, self::holdsAny(?, $requestValues));
                $built = $isFed ? self::valueClassOf($class, $call, $file) : null;

                if ($built !== null) {
                    $builds[] = [
                        $method,
                        $call,
                        $built,
                    ];
                }
            }
        }

        return $builds;
    }

    /**
     * The names of the request and of every local the method makes of it, in the order they are assigned.
     *
     * @param  ClassMethod  $method
     * @param  string  $request
     * @return list<string>
     */
    private static function requestValuesIn(ClassMethod $method, string $request): array
    {
        $names = [
            $request,
        ];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $isLocal = $assign->var instanceof Variable && is_string($assign->var->name);

            if ($isLocal && ! self::readsRecords($assign->expr) && self::holdsAny($assign->expr, $names)) {
                $names[] = $assign->var->name;
            }
        }

        return $names;
    }

    /**
     * Whether the code reads records through a model's query: what it finds are the records' values, not the request's.
     */
    private static function readsRecords(Node $code): bool
    {
        $root = $code;

        while ($root instanceof MethodCall) {
            $root = $root->var;
        }

        return $root instanceof StaticCall && $root->name instanceof Identifier && $root->name->toString() === 'query';
    }

    /**
     * Whether the code reads one of the variables.
     *
     * @param  Node  $code
     * @param  list<string>  $names
     * @return bool
     */
    private static function holdsAny(Node $code, array $names): bool
    {
        $reads = NodeIndex::findInstanceOf([$code], Variable::class);

        return array_any($reads, static fn (Variable $read): bool => in_array($read->name, $names, true));
    }

    /**
     * The calls of methods in the method, but on a value class itself, which a build of it already covers.
     *
     * @param  ClassMethod  $method
     * @return list<MethodCall|StaticCall>
     */
    private static function methodCallsIn(ClassMethod $method): array
    {
        $methodCalls = NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class);
        $calls = array_values(array_filter($methodCalls, self::takesArguments(...)));

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], StaticCall::class) as $call) {
            $isValueClass = $call->class instanceof Name && Str::endsWith($call->class->getLast(), self::VALUE_ENDINGS);

            if (! $isValueClass && self::takesArguments($call)) {
                $calls[] = $call;
            }
        }

        return $calls;
    }

    /**
     * Whether the call is handed arguments, which a first-class callable such as $this->method(...) is not.
     */
    private static function takesArguments(MethodCall|StaticCall $call): bool
    {
        return ! $call->isPartialFunctionApplication();
    }

    /**
     * The short name of the value class the call gives back; none when it gives back anything else or its support method is not
     * known.
     */
    private static function valueClassOf(Class_ $class, MethodCall|StaticCall $call, ParsedFile $file): string|null
    {
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';
        $owner = self::ownerOf($class, $call);
        $returned = $owner === null ? [] : self::returnedClassesOf($class, $owner, $method, $file);

        foreach ($returned as $returnedClass) {
            $short = Str::afterLast($returnedClass, '\\');

            if (Str::endsWith($short, self::VALUE_ENDINGS)) {
                return $short;
            }
        }

        return null;
    }

    /**
     * The class whose method the call runs: the tool's own for $this, self and static, the type of the tool's property
     * the call is made on, or the class named; none for a call on anything else.
     */
    private static function ownerOf(Class_ $class, MethodCall|StaticCall $call): string|null
    {
        $toolClass = $class->namespacedName?->toString();

        if ($call instanceof StaticCall) {
            $isSelfCall = $call->class instanceof Name && in_array($call->class->toString(), self::SELF_CLASS_NAMES, true);
            $named = $call->class instanceof Name ? CodebaseTree::resolvedNameOf($call->class) : null;

            if ($isSelfCall) {
                return $toolClass;
            }

            return $named;
        }

        if ($call->var instanceof Variable && $call->var->name === 'this') {
            return $toolClass;
        }

        $isToolProperty = $call->var instanceof PropertyFetch && $call->var->var instanceof Variable
            && $call->var->var->name === 'this' && $call->var->name instanceof Identifier;

        if ($isToolProperty) {
            return self::propertyTypeOf($class, $call->var->name->toString());
        }

        return null;
    }

    /**
     * The class the tool's property of the name is typed with, declared or promoted in its constructor.
     */
    private static function propertyTypeOf(Class_ $class, string $property): string|null
    {
        foreach ($class->getProperties() as $declared) {
            foreach ($declared->props as $item) {
                if ($item->name->toString() === $property && $declared->type instanceof Name) {
                    return CodebaseTree::resolvedNameOf($declared->type);
                }
            }
        }

        foreach ($class->getMethod('__construct')?->getParams() ?? [] as $parameter) {
            $isNamed = $parameter->var instanceof Variable && $parameter->var->name === $property;
            $isProperty = $parameter->flags !== 0 && $isNamed;

            if ($isProperty && $parameter->type instanceof Name) {
                return CodebaseTree::resolvedNameOf($parameter->type);
            }
        }

        return null;
    }

    /**
     * The classes a method of the owner declares it gives back: read from the tool's own code for its own method, and
     * from reflection for another class.
     *
     * @param  Class_  $class
     * @param  string  $owner
     * @param  string  $method
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function returnedClassesOf(Class_ $class, string $owner, string $method, ParsedFile $file): array
    {
        if ($owner === $class->namespacedName?->toString()) {
            $type = $class->getMethod($method)?->returnType;

            if ($type instanceof Name) {
                return [
                    CodebaseTree::resolvedNameOf($type),
                ];
            }

            return [];
        }

        foreach ($file->reflectorOf($owner) as $reflector) {
            if ($reflector->hasMethod($method)) {
                return $reflector->method($method)->returnType()->map(self::classNamesOf(...))->getOrElse([]);
            }
        }

        return [];
    }

    /**
     * The classes a declared type names.
     *
     * @param  DeclaredType  $type
     * @return list<string>
     */
    private static function classNamesOf(DeclaredType $type): array
    {
        return $type->classNames();
    }

    /**
     * The name of the parameter that holds the tool's request; none for a method that takes none.
     */
    private static function requestNameOf(ClassMethod $method): string|null
    {
        foreach ($method->getParams() as $parameter) {
            $isRequest = $parameter->type instanceof Name && CodebaseTree::resolvedNameOf($parameter->type) === self::REQUEST;

            if ($isRequest && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                return $parameter->var->name;
            }
        }

        return null;
    }

    /**
     * Every place in the method that builds a value class.
     *
     * @param  ClassMethod  $method
     * @return list<StaticCall|New_>
     */
    private static function buildsIn(ClassMethod $method): array
    {
        $builds = [];

        foreach ([
            StaticCall::class,
            New_::class,
        ] as $type) {
            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], $type) as $build) {
                if ($build->class instanceof Name && Str::endsWith($build->class->getLast(), self::VALUE_ENDINGS)) {
                    $builds[] = $build;
                }
            }
        }

        return $builds;
    }

    /**
     * Whether the build is from() of the request itself.
     */
    private static function isFromRequest(StaticCall|New_ $build, string $request): bool
    {
        $isFrom = $build instanceof StaticCall && $build->name instanceof Identifier && $build->name->toString() === 'from'
            && ! $build->isPartialFunctionApplication();

        $given = $isFrom ? ($build->getArgs()[0]->value ?? null) : null;

        return $given instanceof Variable && $given->name === $request;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ToolDataWriter();
    }

    /**
     * Whether the build is from() of a record the tool read, as for its output: a local not made of the request itself.
     */
    private static function isFromRecord(StaticCall|New_ $build, ClassMethod $method, string $request): bool
    {
        $isFrom = $build instanceof StaticCall && $build->name instanceof Identifier && $build->name->toString() === 'from'
            && ! $build->isPartialFunctionApplication();

        $given = $isFrom ? ($build->getArgs()[0]->value ?? null) : null;

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $isGiven = $given instanceof Variable && $assign->var instanceof Variable && $assign->var->name === $given->name;

            if ($isGiven) {
                $reads = NodeIndex::findInstanceOf([$assign->expr], Variable::class);

                return ! array_any($reads, static fn (Variable $read): bool => $read->name === $request);
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A tool that builds its data by hand is found, in a method of its own too; from() of the request is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The tool.
             */
            private const string TOOL = 'tests/Fixtures/ToolData/Mcp/Tools/TagNoteTool.php';

            /**
             * The name of the fixture's tool that shares its work with another.
             */
            private const string HELPER_TOOL = 'tests/Fixtures/ToolData/Mcp/Tools/DraftNoteTool.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a value class built by hand is found, one built from the request is not',
                        [
                            self::TOOL,
                        ],
                        [
                            self::TOOL.":18\tcommandFor() builds LabelData",
                            self::TOOL.":21\tcommandFor() builds TagNoteData",
                            self::TOOL.":22\tcommandFor() builds NoteAuthorData",
                            self::TOOL.":32\tcolorOf() builds NoteColorData",
                            self::TOOL.":24\tcommandFor() builds NoteColorData through colorOf()",
                        ],
                        leftAfterTool: [
                            self::TOOL.":21\tcommandFor() builds TagNoteData",
                            self::TOOL.":22\tcommandFor() builds NoteAuthorData",
                            self::TOOL.":32\tcolorOf() builds NoteColorData",
                            self::TOOL.":24\tcommandFor() builds NoteColorData through colorOf()",
                        ],
                    ),
                    new FixtureCase(
                        'a helper given the request\'s values that gives back a value class is found, others are not',
                        [
                            self::HELPER_TOOL,
                        ],
                        [
                            self::HELPER_TOOL.":22\tcommandFor() builds NoteDraftData through draft()",
                        ],
                        leftAfterTool: [
                            self::HELPER_TOOL.":22\tcommandFor() builds NoteDraftData through draft()",
                        ],
                    ),
                ];
            }
        };
    }
}
