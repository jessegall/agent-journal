<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\ReturnTagValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ReturnTagValidator finds: adds an @return line, written from the method's declared return type, to each
 * doc comment that carries tags but no @return, after its @param lines. Takes no arguments.
 */
final class ReturnTagWriter extends RefactorTool
{
    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->addReturnTags(...),
        ];
    }

    /**
     * Adds the missing @return lines across the tree.
     */
    private function addReturnTags(CodebaseTree $tree): void
    {
        foreach ($tree->files(['@']) as $file) {
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                if (ReturnTagValidator::lacksReturnTag($method)) {
                    $this->addReturnTag($file, $method);
                }
            }
        }
    }

    /**
     * Puts the method's @return line into its doc comment.
     */
    private function addReturnTag(TreeFile $file, ClassMethod $method): void
    {
        $comment = $method->getDocComment();

        if ($comment === null || $method->returnType === null) {
            return;
        }

        $type = $this->documentTypeOf($file, $method->returnType);
        $lines = explode("\n", $comment->getText());
        $position = $this->returnLinePosition($lines);
        $indent = $this->indentOf($lines[count($lines) - 1]);

        array_splice($lines, $position, 0, ["{$indent}* @return {$type}"]);

        $method->setDocComment(new Doc(implode("\n", $lines)));

        $file->markChanged();
    }

    /**
     * The return type as a doc comment writes it: its own text, with a leading ? written as |null.
     */
    private function documentTypeOf(TreeFile $file, Node $returnType): string
    {
        $start = $returnType->getStartFilePos();
        $length = $returnType->getEndFilePos() - $start + 1;
        $text = substr($file->code, $start, $length);

        if (str_starts_with($text, '?')) {
            return substr($text, 1).'|null';
        }

        return $text;
    }

    /**
     * Where the @return line goes: after the last @param or @template tag and the lines it runs on to, or else before
     * the closing line.
     *
     * @param  list<string>  $lines
     * @return int
     */
    private function returnLinePosition(array $lines): int
    {
        $position = count($lines) - 1;
        $isInTag = false;

        foreach ($lines as $index => $line) {
            $startsTag = preg_match('/^\s*\*\s*@(param|template)/', $line) === 1;
            $isInTag = $startsTag || ($isInTag && $this->continuesTag($line));
            $position = $isInTag ? $index + 1 : $position;
        }

        return $position;
    }

    /**
     * Whether the line carries on the tag above it: text that starts no tag of its own.
     *
     * @return bool
     */
    private function continuesTag(string $line): bool
    {
        return preg_match('/^\s*\*\s+[^@\s]/', $line) === 1;
    }

    /**
     * The spaces before the closing line's star.
     */
    private function indentOf(string $closingLine): string
    {
        return substr($closingLine, 0, strspn($closingLine, ' '));
    }

    // ----------[ Tests ]----------

    /**
     * A tagged doc comment gets its method's @return line after its @param lines.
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
                        'Each tagged doc comment without a return line gets one from the return type.',
                        new ReturnTagWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ReturnTags/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
