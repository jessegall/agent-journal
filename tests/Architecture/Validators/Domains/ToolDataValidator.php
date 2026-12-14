<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\New_;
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
 * An MCP tool that builds a value class from its request by hand. Every tool builds it with XData::from($request): the
 * class reads the arguments by their own names, or in its fromTool() when they are named or shaped differently. Each
 * fault is "place<TAB>method() builds class".
 *
 * @extends CodeValidator<string>
 */
final readonly class ToolDataValidator extends CodeValidator
{
    private const string REQUEST = 'Laravel\Mcp\Request';

    /**
     * How the name of every MCP tool ends.
     */
    private const string TOOL = 'Tool';

    private const array VALUE_ENDINGS = [
        'Data',
        'Dto',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'tool-data:1';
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
            .'as they came: php tools/refactor tool-data --apply.';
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
            && ! $build->isFirstClassCallable();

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
            && ! $build->isFirstClassCallable();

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
            private const string TOOL = 'tests/Fixtures/ToolData/Mcp/Tools/TagNoteTool.php';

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
                        ],
                        leftAfterTool: [
                            self::TOOL.":21\tcommandFor() builds TagNoteData",
                            self::TOOL.":22\tcommandFor() builds NoteAuthorData",
                            self::TOOL.":32\tcolorOf() builds NoteColorData",
                        ],
                    ),
                ];
            }
        };
    }
}
