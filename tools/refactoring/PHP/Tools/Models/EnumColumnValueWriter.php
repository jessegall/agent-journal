<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\EnumColumnValueReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what EnumColumnValueValidator finds: a column cast to an enum given Enum::Case->value, or a literal, in a
 * model's $attributes or an assignment, gets the case itself. Run as php tools/refactor enum-column-values [--apply].
 */
final class EnumColumnValueWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a value: every model that declares its casts.
     */
    private const array MENTIONS = [
        'function casts',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeCases(...),
        ];
    }

    /**
     * Puts the case in place of each stored value given to an enum column.
     */
    private function writeCases(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $name = $class->namespacedName?->toString();

                if ($name !== null && $types->isBelow($name, Model::class)) {
                    $this->writeCasesIn($tree, $file, $class);
                }
            }
        }
    }

    /**
     * Puts the case in place of each stored value the class gives one of its enum columns.
     */
    private function writeCasesIn(CodebaseTree $tree, TreeFile $file, Class_ $class): void
    {
        foreach (EnumColumnValueReader::storedValuesOf($class) as [$value, $column, $cast]) {
            $enum = $tree->classDeclaration($cast);

            if (! $enum instanceof Enum_) {
                continue;
            }

            $case = self::caseFor($value, $enum, $cast);

            if ($case === null) {
                fwrite(STDERR, "by hand: {$file->path}:{$value->getStartLine()}: {$column} takes no case of {$cast}\n");

                continue;
            }

            $file->replace($value, $case);
        }
    }

    /**
     * The case the value stands for: the case of Enum::Case->value, or the case whose stored value is the literal.
     */
    private static function caseFor(Expr $value, Enum_ $enum, string $cast): ClassConstFetch|null
    {
        $named = EnumColumnValueReader::caseOf($value);

        if ($named !== null) {
            return $named;
        }

        $literal = $value instanceof String_ || $value instanceof Int_ ? $value->value : null;
        $short = new Name((string) substr((string) strrchr('\\'.$cast, '\\'), 1));

        foreach ($enum->stmts as $statement) {
            $stored = $statement instanceof EnumCase && ($statement->expr instanceof String_ || $statement->expr instanceof Int_)
                ? $statement->expr->value
                : null;

            if ($literal !== null && $stored === $literal && $statement instanceof EnumCase) {
                return new ClassConstFetch($short, $statement->name);
            }
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a model whose enum column is given a case value and literals.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a case value and a literal given to an enum column become the case; a text column is left',
                        new EnumColumnValueWriter(),
                        [
                            'tests/Fixtures/RefactorTools/EnumColumnValues/Shelf.php',
                            'tests/Fixtures/RefactorTools/EnumColumnValues/ShelfState.php',
                        ],
                    ),
                ];
            }
        };
    }
}
