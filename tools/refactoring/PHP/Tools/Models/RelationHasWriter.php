<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\RelationFindReader;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what RelationHasValidator finds: a find read of a relation that is only asked whether it holds a record becomes
 * the relation's has read. A local asked in the next statement alone goes, any other is named after the question. Run it
 * with php tools/refactor relation-has-reads [--apply].
 */
final class RelationHasWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeHasReads(...),
        ];
    }

    /**
     * Writes the has read in place of each find read that is only asked whether it holds a record.
     */
    private function writeHasReads(CodebaseTree $tree): void
    {
        $finds = self::findsWithHasRead($tree);

        foreach ($tree->files(['isDefined', 'isEmpty']) as $file) {
            foreach (RelationFindReader::replaceableFindsIn($file->statements) as $find) {
                if (in_array(RelationFindReader::nameOf($find), $finds, true)) {
                    self::writeHasRead($file, $find);
                }
            }
        }
    }

    /**
     * The names of the generated find reads that have a has read beside them and that no other class declares.
     *
     * @param  CodebaseTree  $tree
     * @return list<string>
     */
    private static function findsWithHasRead(CodebaseTree $tree): array
    {
        $generated = [];
        $declared = [];

        foreach ([
            ...$tree->generatedFiles(),
            ...$tree->files(['function find', 'model-api']),
        ] as $file) {
            array_push($generated, ...RelationFindReader::generatedNamesIn($file->statements));
            array_push($declared, ...RelationFindReader::declaredFindsIn($file->statements));
        }

        return array_values(array_filter(
            array_diff($generated, $declared),
            static fn (string $name): bool => in_array(RelationFindReader::hasNameOf($name), $generated, true),
        ));
    }

    /**
     * Makes the find read the has read, and each question asked of its Option the answer itself.
     */
    private static function writeHasRead(TreeFile $file, MethodCall $find): void
    {
        $questions = RelationFindReader::questionsOf($find);
        $kept = $find->getAttribute('parent');
        $hasName = RelationFindReader::hasNameOf(RelationFindReader::nameOf($find));
        $has = new MethodCall($find->var, $hasName, $find->args);

        if (! $kept instanceof Assign) {
            self::replaceQuestion($file, $questions[0], $has);

            return;
        }

        if (count($questions) === 1 && self::removeBefore($kept, $questions[0])) {
            self::replaceQuestion($file, $questions[0], $has);

            return;
        }

        foreach ($questions as $question) {
            self::replaceQuestion($file, $question, new Variable($hasName));
        }

        $file->replace($kept, new Assign(new Variable($hasName), $has));
    }

    /**
     * Puts the has read in place of the question: as it is for isDefined(), turned around for isEmpty(), and with no ! of
     * its own where the question stood behind one.
     */
    private static function replaceQuestion(TreeFile $file, MethodCall $question, Expr $hasRead): void
    {
        $isNoneQuestion = RelationFindReader::nameOf($question) === 'isEmpty';
        $parent = $question->getAttribute('parent');

        if ($isNoneQuestion && $parent instanceof BooleanNot) {
            $file->replace($parent, $hasRead);

            return;
        }

        $file->replace($question, $isNoneQuestion ? new BooleanNot($hasRead) : $hasRead);
    }

    /**
     * Removes the statement that sets the local when the very next one asks the question; whether it did.
     */
    private static function removeBefore(Assign $kept, MethodCall $question): bool
    {
        $statement = $kept->getAttribute('parent');
        $holder = $statement->getAttribute('parent');
        $position = (int) array_search($statement, $holder->stmts ?? [], true);
        $next = $holder->stmts[$position + 1] ?? null;

        if ($next === null || NodeIndex::findFirst($next, static fn ($node): bool => $node === $question) === null) {
            return false;
        }

        array_splice($holder->stmts, $position, 1);

        return true;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixture: a read asked in place or in the next statement, and one asked twice.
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
                        'a find read that is only asked whether it holds a record becomes the has read',
                        new RelationHasWriter(),
                        [
                            'tests/Fixtures/RefactorTools/RelationHasReads/Shelf.php',
                            'tests/Fixtures/RefactorTools/RelationHasReads/ShelfRelationApi.php',
                        ],
                    ),
                ];
            }
        };
    }
}
