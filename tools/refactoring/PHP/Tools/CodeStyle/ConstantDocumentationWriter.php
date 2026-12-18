<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\ConstantDocumentationValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ConstantDocumentationValidator finds: each constant without a doc comment in a class that has one anywhere
 * gets one that names it in words, such as "The status file." for STATUS_FILE. Takes no arguments.
 */
final class ConstantDocumentationWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->documentConstants(...),
        ];
    }

    /**
     * Writes a doc comment above each bare constant of every documented class.
     */
    private function documentConstants(CodebaseTree $tree): void
    {
        foreach ($tree->files(['const ']) as $file) {
            $classes = array_filter($file->nodesOf(ClassLike::class), ConstantDocumentationValidator::isDocumented(...));
            $bare = array_merge(...array_values(array_map(ConstantDocumentationValidator::bareConstantsOf(...), $classes)));

            if ($bare === [] || $file->hasNewCode()) {
                continue;
            }

            $lines = explode("\n", $file->code);

            foreach ($bare as $constant) {
                $lines = self::withComment($lines, $constant);
            }

            $file->rewriteText(implode("\n", $lines));
        }
    }

    /**
     * The lines of the file with a doc comment above the constant, apart from a member right above it.
     *
     * @param  array<int, string>  $lines
     * @param  ClassConst  $constant
     * @return array<int, string>
     */
    private static function withComment(array $lines, ClassConst $constant): array
    {
        $index = $constant->getStartLine() - 1;
        $line = $lines[$index];
        $indent = substr($line, 0, strspn($line, ' '));
        $text = self::sentenceOf($constant->consts[0]->name->toString());
        $above = Option::fromArraysValue($lines, $index - 1)->map(trim(...))->flatMap(Option::fromValue(...));
        $pieces = [];

        if ($above->filterNot(self::opensBlock(...))->isDefined()) {
            $pieces[] = "\n";
        }

        $pieces[] = "{$indent}/**\n{$indent} * {$text}\n{$indent} */\n{$line}";

        $lines[$index] = implode($pieces);

        return $lines;
    }

    /**
     * Whether the line opens a block, so a comment below it needs no blank line above.
     */
    private static function opensBlock(string $line): bool
    {
        return str_ends_with($line, '{');
    }

    /**
     * The constant's name as a sentence: STATUS_FILE is "The status file.".
     */
    private static function sentenceOf(string $name): string
    {
        $words = strtolower(str_replace('_', ' ', $name));

        return "The {$words}.";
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
                        'Each bare constant of a documented class gets a doc comment that names it; a class with none keeps none.',
                        new ConstantDocumentationWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ConstantDocBlocks/Lamps.php',
                        ],
                    ),
                ];
            }
        };
    }
}
