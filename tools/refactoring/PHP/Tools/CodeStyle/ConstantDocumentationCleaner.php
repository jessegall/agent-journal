<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\ConstantDocumentationValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ConstantDocumentationValidator finds: the doc comment of a constant that only repeats its name goes, such as
 * "The status file." above STATUS_FILE. Takes no arguments.
 */
final class ConstantDocumentationCleaner extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->cleanConstants(...)];
    }

    /**
     * Takes away the comments that only repeat the name of their constant.
     */
    private function cleanConstants(CodebaseTree $tree): void
    {
        foreach ($tree->files(['const ']) as $file) {
            $classes = array_values($file->nodesOf(ClassLike::class));
            $repeated = array_merge(...array_map(ConstantDocumentationValidator::repeatedConstantsOf(...), $classes));

            if ($repeated === [] || $file->hasNewCode()) {
                continue;
            }

            $file->rewriteText(implode("\n", self::withoutComments(explode("\n", $file->code), $repeated)));
        }
    }

    /**
     * The lines of the file without those of the comments above the constants.
     *
     * @param  array<int, string>  $lines
     * @param  list<ClassConst>  $constants
     * @return array<int, string>
     */
    private static function withoutComments(array $lines, array $constants): array
    {
        foreach ($constants as $constant) {
            $comment = $constant->getDocComment();

            foreach ($comment === null ? [] : range($comment->getStartLine(), $comment->getEndLine()) as $line) {
                unset($lines[$line - 1]);
            }
        }

        return $lines;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'A comment that only repeats the name of its constant goes; one that says more stays.',
                        new ConstantDocumentationCleaner(),
                        ['tests/Fixtures/RefactorTools/ConstantDocBlocks/Lamps.php'],
                    ),
                ];
            }
        };
    }
}
