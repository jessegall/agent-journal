<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\GeneratorReturnWriter;

/**
 * A method that yields and declares another return type than Generator, such as iterable: what it gives back is a
 * generator, and its type says so. Each fault is "location<TAB>method()".
 *
 * @extends CodeValidator<string>
 */
final readonly class GeneratorReturnValidator extends CodeValidator
{
    /**
     * The generator.
     */
    private const string GENERATOR = 'Generator';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'generator-return:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (self::yieldsWithWrongType($method)) {
                $faults[] = "{$file->path}:{$method->getStartLine()}\t{$method->name->toString()}()";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_merge(...array_values($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A method that yields returns Generator: php tools/refactor generator-returns --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new GeneratorReturnWriter();
    }

    /**
     * Whether the method yields itself, outside a closure of its own, and declares another return type than Generator.
     */
    public static function yieldsWithWrongType(ClassMethod $method): bool
    {
        return self::yieldsItself($method) && ! self::returnsGenerator($method);
    }

    /**
     * Whether a yield of the method stands in its own body, not in a closure inside it.
     */
    private static function yieldsItself(ClassMethod $method): bool
    {
        $yields = NodeIndex::find($method->stmts ?? [], self::isYield(...));
        $nested = NodeIndex::find($method->stmts ?? [], self::isClosure(...));
        $nestedYields = NodeIndex::find($nested, self::isYield(...));

        return count($yields) > count($nestedYields);
    }

    /**
     * Whether the method's declared return type is Generator.
     */
    private static function returnsGenerator(ClassMethod $method): bool
    {
        $type = $method->returnType;

        return $type instanceof Name && $type->getLast() === self::GENERATOR;
    }

    /**
     * Whether the node is a yield or a yield from.
     */
    private static function isYield(Node $node): bool
    {
        return $node instanceof Yield_ || $node instanceof YieldFrom;
    }

    /**
     * Whether the node is a closure or an arrow function, whose yields are its own.
     */
    private static function isClosure(Node $node): bool
    {
        return $node instanceof Closure || $node instanceof ArrowFunction;
    }

    // ----------[ Tests ]----------

    /**
     * A yielding method typed iterable or without a type is found; one typed Generator, one whose closure yields and one
     * that only returns an iterable are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/GeneratorReturns/Shelf.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a yielding method typed iterable or untyped is found',
                        [
                            self::FIXTURE,
                        ],
                        [
                            self::FIXTURE.":16\tbooks()",
                            self::FIXTURE.":26\tauthors()",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
